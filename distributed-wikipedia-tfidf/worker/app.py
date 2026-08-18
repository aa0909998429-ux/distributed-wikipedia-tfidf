import os
import re
import time
import json
import math
import logging
import subprocess
import threading
import requests
import jieba
from bs4 import BeautifulSoup
from collections import Counter
from urllib.parse import urlparse

SHARE_DIR          = '/share'
SCAN_INTERVAL      = 5
HEARTBEAT_INTERVAL = 5
LOCK_TIMEOUT       = 30
SYSINFO_INTERVAL   = 3
LOCK_FILE          = 'output.lock'
OUTPUT_FILE        = 'output.txt'
META_FILE          = 'meta.json'
INPUT_FILE         = 'input.txt'
SYSLOG_FILE        = 'system.log'

WORKER_ID = os.environ.get('WORKER_ID', str(os.getpid()))

logging.basicConfig(
    level=logging.INFO,
    format=f'[Worker-{WORKER_ID}] %(asctime)s %(levelname)s %(message)s',
    datefmt='%H:%M:%S',
)
log = logging.getLogger(__name__)

STOPWORDS = set([
    '的', '了', '在', '是', '我', '有', '和', '就', '不', '人', '都', '一',
    '一个', '上', '也', '很', '到', '说', '要', '去', '你', '会', '着',
    '没有', '看', '好', '自己', '这', '那', '来', '他', '她', '它',
    '们', '与', '及', '或', '但', '而', '可', '由', '为', '以', '且',
    '对', '等', '中', '后', '前', '下', '时', '被', '于', '把', '从',
    '其', '所', '当', '如', '则', '已', '将', '此', '这个', '那个',
    'the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to',
    'for', 'of', 'with', 'is', 'was', 'are', 'were', 'be', 'been',
    'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'can',
    'could', 'should', 'may', 'might', 'that', 'this', 'it', 'its',
    'by', 'from', 'as', 'also', 'not', 'no', 'more', 'other', 'than',
    'into', 'about', 'which', 'who', 'what', 'when', 'where', 'how',
    'their', 'they', 'he', 'she', 'we', 'you', 'i', 'up', 'out',
    'if', 'then', 'so', 'such', 'there', 'these', 'those', 'all',
    '：', '。', '，', '、', '；', '！', '？', '"', '"', '「', '」',
])


# ─── System log ───────────────────────────────────────────────────────────────

def append_syslog(message: str):
    """Append a timestamped line to /share/system.log (safe for concurrent writers)."""
    log_path = os.path.join(SHARE_DIR, SYSLOG_FILE)
    ts   = time.strftime('%Y-%m-%d %H:%M:%S')
    line = f'[{ts}] {message}\n'
    try:
        with open(log_path, 'a', encoding='utf-8') as f:
            f.write(line)
        try:
            os.chmod(log_path, 0o666)
        except OSError:
            pass
    except OSError as exc:
        log.warning(f'Failed to write syslog: {exc}')


# ─── Lock helpers ─────────────────────────────────────────────────────────────

def try_acquire_lock(job_dir: str) -> bool:
    """Atomic lock acquisition (O_CREAT | O_EXCL). Writes worker ID + timestamp."""
    lock_path = os.path.join(job_dir, LOCK_FILE)
    try:
        fd = os.open(lock_path, os.O_CREAT | os.O_EXCL | os.O_WRONLY)
        os.write(fd, f'worker={WORKER_ID}\npid={os.getpid()}\ntime={time.time()}\n'.encode())
        os.close(fd)
        return True
    except (FileExistsError, OSError):
        return False


def lock_age(lock_path: str) -> float:
    """Return lock age in seconds (0 if unreadable — treat as fresh)."""
    try:
        with open(lock_path, 'r', encoding='utf-8') as f:
            content = f.read()
        for line in content.splitlines():
            if line.startswith('time='):
                ts = float(line.split('=', 1)[1].strip())
                return time.time() - ts
    except (OSError, ValueError):
        pass
    return 0.0


def update_heartbeat(lock_path: str, stop_event: threading.Event):
    """Periodically rewrite the lock file timestamp to signal liveness."""
    while not stop_event.wait(HEARTBEAT_INTERVAL):
        try:
            with open(lock_path, 'w', encoding='utf-8') as f:
                f.write(f'worker={WORKER_ID}\npid={os.getpid()}\ntime={time.time()}\n')
        except OSError:
            pass


# ─── Sysinfo monitor ──────────────────────────────────────────────────────────

def collect_sysinfo() -> dict:
    """Run top -bn 1 -i -c and extract CPU% and MEM%."""
    cpu_pct = 0.0
    mem_pct = 0.0
    try:
        result = subprocess.run(
            ['top', '-bn', '1', '-i', '-c'],
            capture_output=True, text=True, timeout=10
        )
        for line in result.stdout.splitlines():
            if re.match(r'%?Cpu\(s\)', line, re.I):
                m = re.search(r'([\d.]+)\s+id', line)
                if m:
                    cpu_pct = max(0.0, min(100.0, round(100.0 - float(m.group(1)), 1)))
            elif re.match(r'[KMG]iB\s+Mem', line, re.I) or re.match(r'Mem:', line):
                t_m = re.search(r'([\d.]+)\s+total', line)
                u_m = re.search(r'([\d.]+)\s+used', line)
                if t_m and u_m:
                    total = float(t_m.group(1))
                    used  = float(u_m.group(1))
                    if total > 0:
                        mem_pct = round(used / total * 100, 1)
    except Exception as e:
        log.debug(f'sysinfo collection failed: {e}')
    return {'worker_id': WORKER_ID, 'cpu_pct': cpu_pct, 'mem_pct': mem_pct, 'timestamp': time.time()}


def sysinfo_loop():
    """Background thread: write worker metrics every SYSINFO_INTERVAL seconds."""
    sysinfo_path = os.path.join(SHARE_DIR, f'worker{WORKER_ID}_sysinfo.json')
    while True:
        info = collect_sysinfo()
        try:
            tmp = sysinfo_path + '.tmp'
            with open(tmp, 'w', encoding='utf-8') as f:
                json.dump(info, f)
            os.replace(tmp, sysinfo_path)
            os.chmod(sysinfo_path, 0o666)
        except OSError as e:
            log.warning(f'Failed to write sysinfo: {e}')
        time.sleep(SYSINFO_INTERVAL)


# ─── Wikipedia fetch + TF-IDF ─────────────────────────────────────────────────

def fetch_wiki_text(url: str) -> str:
    try:
        parsed = urlparse(url)
        host = (parsed.hostname or '').lower()
        if parsed.scheme != 'https' or not (host == 'wikipedia.org' or host.endswith('.wikipedia.org')):
            log.warning(f'Rejected non-Wikipedia URL: {url}')
            return ''
        headers = {'User-Agent': 'Mozilla/5.0 (WikiCrawler/1.0)'}
        resp = requests.get(url, headers=headers, timeout=20)
        resp.raise_for_status()
        resp.encoding = resp.apparent_encoding or 'utf-8'
        soup = BeautifulSoup(resp.text, 'lxml')
        for tag in soup.select(
            'sup, .reference, .navbox, .infobox, .sidebar, '
            '.toc, #toc, .mw-editsection, script, style, '
            '.reflist, .references'
        ):
            tag.decompose()
        content_div = soup.find('div', id='mw-content-text') or soup.find('body')
        paragraphs = content_div.find_all('p') if content_div else []
        return ' '.join(p.get_text(separator=' ') for p in paragraphs).strip()
    except Exception as e:
        log.warning(f'Failed to fetch {url}: {e}')
        return ''


def tokenize(text: str) -> list[str]:
    words = jieba.lcut(text, cut_all=False)
    result = []
    for w in words:
        w = w.strip()
        if len(w) < 2:
            continue
        if w.lower() in STOPWORDS:
            continue
        if not any(c.isalpha() or '一' <= c <= '鿿' for c in w):
            continue
        result.append(w.lower())
    return result


def compute_tfidf(documents: list[list[str]]) -> dict[str, float]:
    N = len(documents)
    if N == 0:
        return {}
    df: Counter = Counter()
    tf_per_doc: list[dict[str, float]] = []
    for doc in documents:
        total = len(doc)
        if total == 0:
            tf_per_doc.append({})
            continue
        freq = Counter(doc)
        tf = {term: count / total for term, count in freq.items()}
        tf_per_doc.append(tf)
        for term in freq:
            df[term] += 1
    scores: dict[str, float] = {}
    for doc_tf in tf_per_doc:
        for term, tf_val in doc_tf.items():
            idf = math.log(N / (1 + df[term])) + 1
            scores[term] = scores.get(term, 0.0) + tf_val * idf
    return scores


# ─── Job processing ───────────────────────────────────────────────────────────

def process_job(job_dir: str):
    """Fetch URLs, compute TF-IDF, write output.txt + meta.json. Maintains heartbeat."""
    input_path  = os.path.join(job_dir, INPUT_FILE)
    output_path = os.path.join(job_dir, OUTPUT_FILE)
    meta_path   = os.path.join(job_dir, META_FILE)
    lock_path   = os.path.join(job_dir, LOCK_FILE)
    job_id      = os.path.basename(job_dir)

    stop_hb = threading.Event()
    hb_thread = threading.Thread(
        target=update_heartbeat, args=(lock_path, stop_hb), daemon=True
    )
    hb_thread.start()

    try:
        with open(input_path, 'r', encoding='utf-8') as f:
            urls = [line.strip() for line in f if line.strip()]

        log.info(f'Processing {len(urls)} URL(s) in {job_dir}')
        documents = []
        for url in urls:
            log.info(f'  Fetching: {url}')
            text   = fetch_wiki_text(url)
            tokens = tokenize(text)
            documents.append(tokens)
            log.info(f'  -> {len(tokens)} tokens extracted')

        if not any(documents):
            log.warning('All documents empty — nothing to analyse')
            top10 = []
        else:
            scores     = compute_tfidf(documents)
            top10_items = sorted(scores.items(), key=lambda x: x[1], reverse=True)[:10]
            top10      = [{'keyword': k, 'score': round(v, 8)} for k, v in top10_items]

        # Write output atomically
        tmp_out = output_path + '.tmp'
        with open(tmp_out, 'w', encoding='utf-8') as f:
            json.dump(top10, f, ensure_ascii=False, indent=2)
        os.replace(tmp_out, output_path)
        os.chmod(output_path, 0o666)

        # Write meta.json so dashboard can display which worker completed this job
        meta = {
            'worker_id':    WORKER_ID,
            'completed_at': time.time(),
            'url_count':    len(urls),
            'top_keyword':  top10[0]['keyword'] if top10 else '',
        }
        tmp_meta = meta_path + '.tmp'
        with open(tmp_meta, 'w', encoding='utf-8') as f:
            json.dump(meta, f, ensure_ascii=False)
        os.replace(tmp_meta, meta_path)
        os.chmod(meta_path, 0o666)

        top_kw = top10[0]['keyword'] if top10 else 'N/A'
        log.info(f'Done. Top keyword: {top_kw}')
        append_syslog(
            f'[DONE] Worker-{WORKER_ID} 完成任務 #{job_id} — '
            f'分析 {len(urls)} 個 URL，Top 關鍵字：{top_kw}'
        )
    finally:
        stop_hb.set()
        hb_thread.join(timeout=HEARTBEAT_INTERVAL + 1)


# ─── Main scan loop ───────────────────────────────────────────────────────────

def scan_and_pick():
    """Scan /share for unclaimed jobs. Watchdog reclaims stale locks."""
    try:
        entries = os.listdir(SHARE_DIR)
    except OSError:
        return

    for entry in sorted(entries):
        job_dir = os.path.join(SHARE_DIR, entry)
        if not os.path.isdir(job_dir):
            continue

        input_path  = os.path.join(job_dir, INPUT_FILE)
        output_path = os.path.join(job_dir, OUTPUT_FILE)
        lock_path   = os.path.join(job_dir, LOCK_FILE)

        if not os.path.exists(input_path) or os.path.exists(output_path):
            continue

        if os.path.exists(lock_path):
            age = lock_age(lock_path)
            if age > LOCK_TIMEOUT:
                log.warning(f'Watchdog: stale lock in job {entry} (age: {age:.1f}s), reclaiming')
                try:
                    os.remove(lock_path)
                    append_syslog(
                        f'[WATCHDOG] Worker-{WORKER_ID} 偵測到節點失效 — '
                        f'任務 #{entry} 的 lock 逾時 {age:.1f}s，'
                        f'已強制釋放，任務重回佇列等待重派'
                    )
                except OSError:
                    continue
            else:
                continue

        if not try_acquire_lock(job_dir):
            log.debug(f'Job {entry} already claimed by another worker')
            continue

        log.info(f'Claimed job: {entry}')
        append_syslog(f'[INFO] Worker-{WORKER_ID} 接手任務 #{entry}')
        try:
            process_job(job_dir)
        except Exception as e:
            log.error(f'Job {entry} failed: {e}', exc_info=True)
            append_syslog(f'[ERROR] Worker-{WORKER_ID} 任務 #{entry} 發生錯誤：{e}')
            try:
                os.remove(lock_path)
            except OSError:
                pass
        break


def main():
    log.info(f'Worker started. Watching {SHARE_DIR} every {SCAN_INTERVAL}s')
    jieba.initialize()

    t = threading.Thread(target=sysinfo_loop, daemon=True)
    t.start()
    log.info('Sysinfo monitor started')

    append_syslog(f'[INFO] Worker-{WORKER_ID} 節點啟動，開始監聽任務佇列')

    while True:
        scan_and_pick()
        time.sleep(SCAN_INTERVAL)


if __name__ == '__main__':
    main()
