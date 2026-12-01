#!/usr/bin/env python3
"""
Nirog Bhumi Courses - AI helper for lesson videos.

Turns one lesson video into a protected video folder with:
  * a transcript and captions in the spoken language (Whisper),
  * a translation into the other language (MADLAD-400),
  * an AI voice in the other language (Kokoro), mixed over the original
    sound turned down, so participants can choose to listen in Hindi or
    English,
  * the same encryption as encode-lesson (AES-128 HLS).

Everything runs on your own computer with free, open models. No video,
audio or text is sent anywhere.

Two steps, so a person checks the translation before any voice is made:

  1. python lesson_ai.py prepare "Week 1 - Breath awareness.mp4"
       -> work/week-1-breath-awareness/review.csv  (open in Excel)
  2. Correct the Hindi (or English) column, save as CSV (UTF-8).
  3. python lesson_ai.py build week-1-breath-awareness
       -> out/week-1-breath-awareness/   (upload this folder)

Or both steps at once, without the review (not recommended for health
instructions):  python lesson_ai.py all video.mp4

See README.md in this folder for installation on Windows.
"""
from __future__ import annotations

import argparse
import csv
import json
import math
import os
import re
import secrets
import shutil
import subprocess
import sys
import tempfile
import unicodedata
from pathlib import Path

HERE = Path(__file__).resolve().parent
WORK = Path.cwd() / "work"
OUT = Path.cwd() / "out"

LANG_NAMES = {"en": "English", "hi": "हिन्दी"}
# Kokoro voices. Hindi: hf_alpha / hf_beta (women), hm_omega / hm_psi (men).
DEFAULT_VOICE = {"hi": "hf_alpha", "en": "af_heart"}
KOKORO_LANG = {"hi": "h", "en": "a"}
TRANSLATORS = {
    # Apache-2.0. Best quality of the free models we tried; about 6 GB of memory.
    "madlad": "google/madlad400-3b-mt",
    # CC-BY-4.0. Small and fast, weaker; credit "OPUS-MT, University of Helsinki".
    "opus": {"en-hi": "Helsinki-NLP/opus-mt-en-hi", "hi-en": "Helsinki-NLP/opus-mt-hi-en"},
}


# --------------------------------------------------------------------------- small helpers

def say(msg: str) -> None:
    print(msg, flush=True)


def run(cmd: list[str], **kw) -> subprocess.CompletedProcess:
    return subprocess.run(cmd, check=True, **kw)


def need(tool: str) -> None:
    if not shutil.which(tool):
        sys.exit(f"{tool} is not installed or not on PATH. See README.md.")


def slug(name: str) -> str:
    s = unicodedata.normalize("NFKD", name).encode("ascii", "ignore").decode()
    s = re.sub(r"[^a-z0-9]+", "-", s.lower()).strip("-")
    return s or "lesson"


def stamp(t: float) -> str:
    t = max(0.0, t)
    h = int(t // 3600)
    m = int(t % 3600 // 60)
    s = t - h * 3600 - m * 60
    return f"{h:02d}:{m:02d}:{s:06.3f}"


def clock(t: float) -> str:
    t = int(max(0, t))
    return f"{t // 60}:{t % 60:02d}" if t < 3600 else f"{t // 3600}:{t % 3600 // 60:02d}:{t % 60:02d}"


def probe(video: Path) -> dict:
    out = subprocess.run(
        ["ffprobe", "-v", "error", "-print_format", "json", "-show_streams", "-show_format", str(video)],
        check=True, capture_output=True, text=True,
    ).stdout
    data = json.loads(out)
    v = next((s for s in data["streams"] if s["codec_type"] == "video"), None)
    a = next((s for s in data["streams"] if s["codec_type"] == "audio"), None)
    if not v:
        sys.exit("This file has no video picture. For audio lessons use encode-lesson --audio.")
    w, h = int(v["width"]), int(v["height"])
    rot = 0
    for side in v.get("side_data_list", []) or []:
        if "rotation" in side:
            rot = abs(int(side["rotation"]))
    rot = rot or abs(int((v.get("tags") or {}).get("rotate", 0) or 0))
    if rot in (90, 270):
        w, h = h, w
    return {"width": w, "height": h, "duration": float(data["format"]["duration"]), "has_audio": bool(a)}


# --------------------------------------------------------------------------- 1. transcribe

def transcribe(video: Path, work: Path, lang: str, model_name: str, on_progress=None) -> tuple[str, list[dict]]:
    from faster_whisper import WhisperModel

    wav = work / "speech.wav"
    run(["ffmpeg", "-hide_banner", "-loglevel", "error", "-y", "-i", str(video), "-vn", "-ac", "1", "-ar", "16000", str(wav)])
    device = "cuda" if _has_cuda() else "cpu"
    say(f"Listening to the video with Whisper ({model_name}, {device}). This is the slowest step…")
    model = WhisperModel(model_name, device=device, compute_type="float16" if device == "cuda" else "int8")
    import soundfile as sf
    # Read the audio ourselves (16 kHz mono), so no extra audio library is needed.
    audio, _ = sf.read(str(wav), dtype="float32")
    segments, info = model.transcribe(
        audio,
        language=None if lang == "auto" else lang,
        vad_filter=True,
        # Split at short pauses: long stretches make Whisper drop punctuation
        # (and sometimes words), and long lines translate badly.
        vad_parameters={"min_silence_duration_ms": 500, "speech_pad_ms": 200},
        word_timestamps=True,
        beam_size=5,
        condition_on_previous_text=False,
        # Helps Whisper spell the words of this field correctly.
        initial_prompt="Naturopathy, Ayurveda, acupressure, yoga, pranayama, mudra, diabetes, blood sugar.",
    )
    out = []
    for seg in segments:
        text = seg.text.strip()
        if not text:
            continue
        words = [[round(w.start, 2), round(w.end, 2), w.word] for w in (seg.words or [])]
        out.append({"start": round(seg.start, 2), "end": round(seg.end, 2), "src": text, "words": words})
        say(f"  {clock(seg.start)}  {text}")
        if on_progress and info.duration:
            on_progress(int(70 * seg.end / info.duration), "Listening to the video")
    spoken = info.language if lang == "auto" else lang
    if spoken not in LANG_NAMES:
        say(f"Note: the video sounds like '{spoken}'. Only Hindi and English get a second language.")
    return spoken, out


def _has_cuda() -> bool:
    try:
        import torch
        return bool(torch.cuda.is_available())
    except Exception:  # noqa: BLE001
        return False


def sentences(segs: list[dict], limit: int = 180) -> list[dict]:
    """
    Whole sentences, rebuilt from Whisper's words: a sentence ends at a full
    stop (or ? ! ।). Whisper's own pieces often stop mid-sentence, and a
    translation is much better with the whole sentence. Very long stretches
    without a full stop are cut at a pause.
    """
    words = [w for s in segs for w in s["words"] if w[2].strip()]
    if not words:
        return [dict(s, words=[]) for s in segs]
    out, cur = [], []

    def close():
        if cur:
            text = "".join(w[2] for w in cur).strip()
            out.append({"start": cur[0][0], "end": cur[-1][1], "src": text, "words": list(cur)})
            cur.clear()

    for i, w in enumerate(words):
        cur.append(w)
        length = sum(len(x[2]) for x in cur)
        gap = words[i + 1][0] - w[1] if i + 1 < len(words) else 9
        if re.search(r"[.!?।॥]$", w[2].strip()) and (length > 40 or gap > 0.6):
            close()
        elif gap > 2.5 or (length > limit and gap > 0.3) or length > limit * 1.6:
            close()
    close()
    return out


# --------------------------------------------------------------------------- 2. translate

class Translator:
    def __init__(self, engine: str):
        self.engine = engine
        self.cache: dict = {}

    def __call__(self, texts: list[str], src: str, tgt: str) -> list[str]:
        if not texts:
            return []
        import torch
        if self.engine == "madlad":
            from transformers import T5ForConditionalGeneration, T5Tokenizer
            if "m" not in self.cache:
                say("Loading the translation model (MADLAD-400, about 12 GB the first time)…")
                name = TRANSLATORS["madlad"]
                dtype = torch.float16 if _has_cuda() else torch.bfloat16
                self.cache["t"] = T5Tokenizer.from_pretrained(name)
                self.cache["m"] = T5ForConditionalGeneration.from_pretrained(name, torch_dtype=dtype)
                if _has_cuda():
                    self.cache["m"] = self.cache["m"].to("cuda")
            tok, model = self.cache["t"], self.cache["m"]
            prefix = f"<2{tgt}> "
        else:
            from transformers import MarianMTModel, MarianTokenizer
            key = f"{src}-{tgt}"
            if key not in TRANSLATORS["opus"]:
                sys.exit(f"The fast translator cannot translate {src} to {tgt}.")
            if key not in self.cache:
                name = TRANSLATORS["opus"][key]
                self.cache[key] = (MarianTokenizer.from_pretrained(name), MarianMTModel.from_pretrained(name))
            tok, model = self.cache[key]
            prefix = ""
        out = []
        for i in range(0, len(texts), 8):
            batch = [prefix + t for t in texts[i:i + 8]]
            enc = tok(batch, return_tensors="pt", padding=True, truncation=True, max_length=400).to(model.device)
            with torch.no_grad():
                gen = model.generate(**enc, num_beams=4, max_new_tokens=400)
            out += [t.strip() for t in tok.batch_decode(gen, skip_special_tokens=True)]
            say(f"  translated {min(i + 8, len(texts))} of {len(texts)}")
        return out


def parse_glossary(text: str) -> list[tuple[str, list[str]]]:
    """Lines of: English word,Hindi word|another spelling (# starts a comment)."""
    rules = []
    for row in csv.reader(text.lstrip("\ufeff").splitlines()):
        if len(row) >= 2 and row[0].strip() and not row[0].startswith("#") and row[0].strip().lower() != "english":
            rules.append((row[0].strip().lower(), [w.strip() for w in row[1].split("|") if w.strip()]))
    return rules


def load_glossary() -> list[tuple[str, list[str]]]:
    """glossary.csv: an English word and the Hindi words that must appear for it."""
    path = HERE / "glossary.csv"
    return parse_glossary(path.read_text(encoding="utf-8-sig")) if path.exists() else []


def check(src_text: str, hi_text: str, rules) -> str:
    missing = []
    low = src_text.lower()
    for en, his in rules:
        if re.search(r"\b" + re.escape(en) + r"\b", low) and not any(h in hi_text for h in his):
            missing.append(f"{en} → {' / '.join(his)}")
    return "; ".join(missing)


# --------------------------------------------------------------------------- captions

def cues_from_words(words: list[list], max_chars: int = 84, max_sec: float = 6.5) -> list[tuple[float, float, str]]:
    cues, cur, start = [], "", None
    last_end = 0.0
    for s, e, w in words:
        w = w.strip()
        if not w:
            continue
        if start is None:
            start = s
        candidate = (cur + " " + w).strip()
        too_long = len(candidate) > max_chars or (e - start) > max_sec
        if too_long and cur:
            cues.append((start, last_end, cur))
            cur, start = w, s
        else:
            cur = candidate
        last_end = e
        if re.search(r"[.!?।]$", w) and len(cur) > 30:
            cues.append((start, e, cur))
            cur, start = "", None
    if cur:
        cues.append((start, last_end, cur))
    return cues


def cues_from_text(start: float, end: float, text: str, max_chars: int = 84) -> list[tuple[float, float, str]]:
    """A translated sentence spread over the time the original sentence takes,
    in pieces of about equal length (no single word left on its own)."""
    words = text.split()
    n = max(1, math.ceil(len(text) / max_chars))
    target = len(text) / n
    parts, cur = [], ""
    for w in words:
        if cur and len(parts) < n - 1 and len(cur) + 1 + len(w) / 2 > target:
            parts.append(cur)
            cur = w
        else:
            cur = (cur + " " + w).strip()
    if cur:
        parts.append(cur)
    total = sum(len(p) for p in parts) or 1
    out, t = [], start
    for p in parts:
        d = (end - start) * len(p) / total
        out.append((t, t + d, p))
        t += d
    return out


def wrap(text: str, width: int = 42) -> str:
    if len(text) <= width:
        return text
    mid = len(text) // 2
    left = text.rfind(" ", 0, mid + 8)
    if left < 10:
        return text
    return text[:left] + "\n" + text[left + 1:]


def write_vtt(path: Path, cues) -> None:
    lines = ["WEBVTT", ""]
    for s, e, text in cues:
        if e - s < 0.3:
            e = s + 0.3
        lines += [f"{stamp(s)} --> {stamp(e)}", wrap(text.replace("-->", "→")), ""]
    path.write_text("\n".join(lines), encoding="utf-8")


def write_captions(work: Path, data: dict) -> None:
    src = data["source_lang"]
    subs = work / "subs"
    subs.mkdir(exist_ok=True)
    cues = []
    for s in data["segments"]:
        edited = s.get("edited_src") or s["text"].get(src, "").strip() != s.get("src", s["text"].get(src, "")).strip()
        if edited or not s.get("words"):
            cues += cues_from_text(s["start"], s["end"], s["text"][src])
        else:
            cues += cues_from_words(s["words"])
    write_vtt(subs / f"{src}.vtt", cues)
    for lang in data["targets"]:
        cues = []
        for s in data["segments"]:
            if s["text"].get(lang):
                cues += cues_from_text(s["start"], s["end"], s["text"][lang])
        write_vtt(subs / f"{lang}.vtt", cues)


# --------------------------------------------------------------------------- review sheet

def write_review(work: Path, data: dict) -> Path:
    path = work / "review.csv"
    src, tgts = data["source_lang"], data["targets"]
    with path.open("w", encoding="utf-8-sig", newline="") as f:
        w = csv.writer(f)
        w.writerow(["#", "start", "end", LANG_NAMES.get(src, src)] + [LANG_NAMES.get(t, t) for t in tgts] + ["check"])
        for i, s in enumerate(data["segments"], 1):
            w.writerow([i, clock(s["start"]), clock(s["end"]), s["text"][src]] + [s["text"].get(t, "") for t in tgts] + [s.get("flag", "")])
    return path


def read_review(work: Path, data: dict) -> int:
    path = work / "review.csv"
    if not path.exists():
        return 0
    src, tgts = data["source_lang"], data["targets"]
    changed = 0
    with path.open(encoding="utf-8-sig", newline="") as f:
        rows = list(csv.reader(f))[1:]
    for row in rows:
        try:
            i = int(row[0]) - 1
        except (ValueError, IndexError):
            continue
        if not (0 <= i < len(data["segments"])):
            continue
        seg = data["segments"][i]
        cols = [src] + tgts
        for j, lang in enumerate(cols):
            if 3 + j < len(row):
                new = row[3 + j].strip()
                if new and new != seg["text"].get(lang, ""):
                    seg["text"][lang] = new
                    if lang == src:
                        seg["edited_src"] = True
                    changed += 1
    return changed


# --------------------------------------------------------------------------- 3. voice

def synthesize(work: Path, data: dict, lang: str, voice: str, duration: float) -> Path:
    import numpy as np
    import soundfile as sf
    from kokoro import KPipeline

    say(f"Making the {LANG_NAMES.get(lang, lang)} voice (Kokoro, voice {voice})…")
    pipe = KPipeline(lang_code=KOKORO_LANG[lang], repo_id="hexgrad/Kokoro-82M")
    rate = 24000
    track = np.zeros(int((duration + 2) * rate), dtype=np.float32)
    segs = data["segments"]
    cursor = 0.0
    for i, s in enumerate(segs):
        text = s["text"].get(lang, "").strip()
        if not text:
            continue
        # The time this sentence may use: until the next sentence starts.
        slot_end = segs[i + 1]["start"] if i + 1 < len(segs) else duration
        start = max(s["start"], cursor)
        slot = max(0.6, slot_end - start)

        def speak(speed: float):
            parts = [r.audio.numpy() for r in pipe(text, voice=voice, speed=speed) if r.audio is not None]
            return np.concatenate(parts) if parts else np.zeros(1, dtype=np.float32)

        audio = speak(1.0)
        need_speed = len(audio) / rate / slot
        if need_speed > 1.03:
            # A little faster to fit, but never rushed beyond 1.3×.
            audio = speak(min(1.3, need_speed))
        a = int(start * rate)
        b = min(len(track), a + len(audio))
        track[a:b] += audio[: b - a]
        cursor = start + len(audio) / rate
        if cursor > slot_end + 0.5:
            say(f"  note: line {i + 1} runs {cursor - slot_end:.1f}s long. A shorter translation would fit better.")
    peak = float(np.max(np.abs(track))) or 1.0
    track = track * min(1.0, 0.89 / peak)
    out = work / f"voice-{lang}.wav"
    sf.write(out, track, rate)
    return out


# --------------------------------------------------------------------------- 4. encode

def encode(video: Path, work: Path, data: dict, voices: dict[str, Path], name: str, original_volume: float, sizes: list[int] | None = None) -> Path:
    info = probe(video)
    out = OUT / name
    if out.exists():
        shutil.rmtree(out)
    out.mkdir(parents=True)
    key = secrets.token_bytes(16)
    (out / "enc.key").write_bytes(key)
    keyinfo = Path(tempfile.mkstemp(suffix=".keyinfo")[1])
    keyinfo.write_text(f"key://lesson\n{out / 'enc.key'}\n{secrets.token_hex(16)}\n")

    portrait = info["height"] > info["width"]
    if not sizes:
        sizes = [360, 540, 720]
        if min(info["width"], info["height"]) >= 1080:
            sizes.append(1080)
    # The short side of the picture gets these sizes (works for upright phone videos too).
    scale = (lambda n: f"scale={n}:-2") if portrait else (lambda n: f"scale=-2:{n}")
    fc = [f"[0:v]split={len(sizes)}" + "".join(f"[v{i}]" for i in range(len(sizes)))]
    fc += [f"[v{i}]{scale(n)}[o{i}]" for i, n in enumerate(sizes)]
    src = data["source_lang"]
    audio_maps, audio_names = [], []
    if info["has_audio"]:
        audio_maps.append("0:a:0")
        audio_names.append(src)
    for j, (lang, wav) in enumerate(voices.items()):
        bg = f"[0:a:0]aresample=48000,volume={original_volume}[bg{j}];" if info["has_audio"] else ""
        mix = f"[bg{j}][d{j}]amix=inputs=2:normalize=0:duration=first[m{j}]" if info["has_audio"] else f"[d{j}]anull[m{j}]"
        fc.append(f"{bg}[{j + 1}:a]aresample=48000,pan=stereo|c0=c0|c1=c0,apad[d{j}];{mix}")
        audio_maps.append(f"[m{j}]")
        audio_names.append(lang)

    bitrates = {240: 350, 360: 700, 480: 1100, 540: 1400, 720: 2500, 1080: 4500}
    cmd = ["ffmpeg", "-hide_banner", "-loglevel", "warning", "-stats", "-y", "-i", str(video)]
    for wav in voices.values():
        cmd += ["-i", str(wav)]
    cmd += ["-filter_complex", ";".join(fc)]
    for i in range(len(sizes)):
        cmd += ["-map", f"[o{i}]"]
    for m in audio_maps:
        cmd += ["-map", m]
    cmd += ["-c:v", "libx264", "-preset", "medium", "-profile:v", "main", "-pix_fmt", "yuv420p", "-sc_threshold", "0",
            "-force_key_frames", "expr:gte(t,n_forced*2)"]
    for i, n in enumerate(sizes):
        b = bitrates[n]
        cmd += [f"-b:v:{i}", f"{b}k", f"-maxrate:v:{i}", f"{int(b * 1.1)}k", f"-bufsize:v:{i}", f"{b * 2}k"]
    cmd += ["-c:a", "aac", "-b:a", "96k", "-ac", "2", "-t", f"{info['duration']:.3f}"]
    vmap = [f"v:{i},agroup:aud,name:{n}p" for i, n in enumerate(sizes)]
    amap = [f"a:{j},agroup:aud,language:{lang},name:audio-{lang}" + (",default:yes" if j == 0 else "") for j, lang in enumerate(audio_names)]
    cmd += ["-f", "hls", "-hls_time", "6", "-hls_playlist_type", "vod", "-hls_flags", "single_file",
            "-hls_key_info_file", str(keyinfo), "-master_pl_name", "master.m3u8",
            "-var_stream_map", " ".join(vmap + amap),
            "-hls_segment_filename", str(out / "%v" / "media.ts"), str(out / "%v" / "index.m3u8")]
    say("Encrypting and encoding the video (several sizes, every language)…")
    try:
        run(cmd)
    finally:
        keyinfo.unlink(missing_ok=True)
    for tmp in out.rglob("*.tmp"):
        tmp.unlink()

    # The picture shown before the video plays (a frame from 3 seconds in).
    subprocess.run(["ffmpeg", "-hide_banner", "-loglevel", "error", "-y", "-ss", str(min(3.0, info["duration"] / 3)), "-i", str(video),
                    "-frames:v", "1", "-vf", "scale='if(gt(ih,iw),720,-2)':'if(gt(ih,iw),-2,720)'", "-q:v", "3", str(out / "poster.jpg")], check=False)
    master = (out / "master.m3u8").read_text(encoding="utf-8")
    # Readable names for the language menu (ffmpeg writes "audio_3" and so on).
    master = re.sub(
        r'(#EXT-X-MEDIA:TYPE=AUDIO[^\n]*?)NAME="[^"]*"([^\n]*?LANGUAGE="([a-z]+)")',
        lambda m: f'{m.group(1)}NAME="{LANG_NAMES.get(m.group(3), m.group(3))}"{m.group(2)}',
        master,
    )
    (out / "master.m3u8").write_text(master, encoding="utf-8")

    subs = out / "subs"
    subs.mkdir()
    for vtt in (work / "subs").glob("*.vtt"):
        shutil.copy(vtt, subs / vtt.name)
    transcript = work / "transcript.txt"
    if transcript.exists():
        shutil.copy(transcript, out / "subs" / "transcript.txt")
    return out


def write_transcript(work: Path, data: dict) -> None:
    lines = []
    for lang in [data["source_lang"]] + data["targets"]:
        lines += [f"== {LANG_NAMES.get(lang, lang)} ==", ""]
        lines += [f"[{clock(s['start'])}] {s['text'].get(lang, '')}" for s in data["segments"]]
        lines.append("")
    (work / "transcript.txt").write_text("\n".join(lines), encoding="utf-8")


# --------------------------------------------------------------------------- commands

def analyse(video: Path, work: Path, name: str, lang: str, to: str, whisper: str, translator: str, rules, on_progress=None) -> dict:
    """Listen, make sentences, translate, check key words."""
    info = probe(video)
    spoken, raw = transcribe(video, work, lang, whisper, on_progress)
    segs = sentences(raw)
    targets = [t for t in (to.split(",") if to else (["hi"] if spoken == "en" else ["en"] if spoken == "hi" else [])) if t and t != spoken]
    tr = Translator(translator)
    for t in targets:
        say(f"Translating into {LANG_NAMES.get(t, t)} ({translator})…")
        if on_progress:
            on_progress(75, f"Translating into {LANG_NAMES.get(t, t)}")
        texts = tr([s["src"] for s in segs], spoken, t)
        for s, x in zip(segs, texts):
            s.setdefault("text", {spoken: s["src"]})[t] = x
    for s in segs:
        s.setdefault("text", {spoken: s["src"]})
        if "hi" in s["text"] and spoken == "en":
            s["flag"] = check(s["src"], s["text"]["hi"], rules)
    return {"video": str(video), "name": name, "source_lang": spoken, "targets": targets,
            "width": info["width"], "height": info["height"], "duration": info["duration"], "segments": segs}


def cmd_prepare(a) -> Path:
    need("ffmpeg")
    need("ffprobe")
    video = Path(a.video).resolve()
    if not video.is_file():
        sys.exit(f"Cannot find {video}")
    name = a.name or slug(video.stem)
    work = WORK / name
    work.mkdir(parents=True, exist_ok=True)
    data = analyse(video, work, name, a.lang, a.to, a.whisper, a.translator, load_glossary())
    segs = data["segments"]
    spoken, targets = data["source_lang"], data["targets"]
    (work / "segments.json").write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding="utf-8")
    write_captions(work, data)
    write_transcript(work, data)
    review = write_review(work, data)
    flagged = sum(1 for s in segs if s.get("flag"))
    say("")
    say(f"Done. {len(segs)} sentences in {LANG_NAMES.get(spoken, spoken)}" + (f", translated into {', '.join(LANG_NAMES.get(t, t) for t in targets)}." if targets else "."))
    if flagged:
        say(f"{flagged} lines need a careful look (see the 'check' column): a key word may be translated wrongly.")
    say(f"Please read and correct: {review}")
    say(f"Then run:  python lesson_ai.py build {name}")
    return work


def cmd_build(a) -> Path:
    need("ffmpeg")
    work = WORK / a.name
    meta = work / "segments.json"
    if not meta.exists():
        sys.exit(f"Run 'prepare' first: {meta} not found.")
    data = json.loads(meta.read_text(encoding="utf-8"))
    changed = read_review(work, data)
    if changed:
        say(f"Using your {changed} corrections from review.csv.")
        (work / "segments.json").write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding="utf-8")
    write_captions(work, data)
    write_transcript(work, data)
    voices = {}
    if not a.no_voice:
        for t in data["targets"]:
            if t in KOKORO_LANG:
                voices[t] = synthesize(work, data, t, a.voice or DEFAULT_VOICE[t], data["duration"])
    sizes = [int(x) for x in a.sizes.split(",") if x.strip().isdigit()] if a.sizes else None
    out = encode(Path(data["video"]), work, data, voices, data["name"], a.original_volume, sizes)
    size = sum(f.stat().st_size for f in out.rglob("*") if f.is_file()) / 1e6
    say("")
    say(f"Ready: {out}  ({size:.0f} MB)")
    say("Upload this whole folder to wp-content/uploads/nirog-academy/media/ and press")
    say("'Find newly uploaded videos' in the Course Studio video library.")
    return out


# --------------------------------------------------------------------------- worker: work for the website

VERSION = "1.8.0"
CONFIG = HERE / "worker.json"


class Site:
    """Talks to the Courses website with the key from Course Studio."""

    def __init__(self, url: str, key: str):
        self.base = url.rstrip("/") + "/wp-json/nirog-academy/v1/worker"
        self.key = key
        self.chunk = 8 * 1024 * 1024

    def call(self, method: str, path: str, body=None, raw: bytes | None = None, params: dict | None = None, timeout: int = 120):
        import urllib.error
        import urllib.parse
        import urllib.request
        url = self.base + path + ("?" + urllib.parse.urlencode(params) if params else "")
        headers = {"X-NBA-Worker": self.key, "User-Agent": f"NirogBhumi-Worker/{VERSION}", "Accept": "application/json"}
        data = None
        if raw is not None:
            data = raw
            headers["Content-Type"] = "application/octet-stream"
        elif body is not None:
            data = json.dumps(body, ensure_ascii=False).encode("utf-8")
            headers["Content-Type"] = "application/json; charset=utf-8"
        last = None
        for attempt in range(5):
            try:
                req = urllib.request.Request(url, data=data, method=method, headers=headers)
                with urllib.request.urlopen(req, timeout=timeout) as res:
                    text = res.read().decode("utf-8") if res.status != 204 else ""
                    return json.loads(text) if text else None
            except urllib.error.HTTPError as e:
                detail = e.read().decode("utf-8", "replace")[:300]
                if e.code in (401, 403):
                    sys.exit("The website refused the key. Make a new key in Course Studio → Videos → Processing computer.")
                if e.code < 500 and e.code != 429:
                    raise RuntimeError(f"{method} {path}: HTTP {e.code} {detail}")
                last = RuntimeError(f"HTTP {e.code} {detail}")
            except (OSError, ValueError) as e:  # network trouble: wait and try again
                last = e
            wait = 5 * (attempt + 1)
            say(f"  (the website did not answer, trying again in {wait} s)")
            import time
            time.sleep(wait)
        raise RuntimeError(f"{method} {path}: {last}")

    def download(self, job: dict, target: Path) -> Path:
        import urllib.request
        size = int(job["source"]["size"])
        have = target.stat().st_size if target.exists() else 0
        if have == size:
            return target
        if have > size:
            target.unlink()
            have = 0
        say(f"Downloading the original video ({size / 1e6:.0f} MB)…")
        while have < size:
            req = urllib.request.Request(f"{self.base}/jobs/{job['id']}/source", headers={
                "X-NBA-Worker": self.key, "User-Agent": f"NirogBhumi-Worker/{VERSION}", "Range": f"bytes={have}-"})
            try:
                with urllib.request.urlopen(req, timeout=120) as res, target.open("ab") as f:
                    if res.status == 200 and have:
                        f.truncate(0)
                        have = 0
                    while True:
                        block = res.read(1024 * 1024)
                        if not block:
                            break
                        f.write(block)
                        have += len(block)
            except OSError as e:
                say(f"  download interrupted ({e}); continuing…")
                import time
                time.sleep(5)
                have = target.stat().st_size
        return target

    def upload_folder(self, job_id: int, folder: Path, on_progress=None) -> None:
        files = sorted(p for p in folder.rglob("*") if p.is_file())
        total = sum(p.stat().st_size for p in files) or 1
        sent = 0
        for p in files:
            rel = p.relative_to(folder).as_posix()
            size = p.stat().st_size
            offset = 0
            with p.open("rb") as f:
                while True:
                    f.seek(offset)
                    block = f.read(self.chunk)
                    res = self.call("POST", f"/jobs/{job_id}/file", raw=block, params={"path": rel, "offset": offset}, timeout=300)
                    offset = int(res["received"])
                    if offset >= size and (block or size == 0):
                        break
                    if not block:
                        break
            sent += size
            if on_progress:
                on_progress(int(90 + 10 * sent / total), "Sending the finished video to the website")


def run_job(site: Site, job: dict, a) -> None:
    import time
    jid = int(job["id"])
    work = WORK / job["entry"]
    work.mkdir(parents=True, exist_ok=True)
    last = [0.0]

    def progress(pct: int, msg: str) -> None:
        if time.time() - last[0] > 15 or pct >= 100:
            last[0] = time.time()
            try:
                site.call("POST", f"/jobs/{jid}/progress", {"pct": pct, "message": msg})
            except RuntimeError:
                pass

    video = work / f"original.{job['source'].get('ext') or 'mp4'}"
    opts = job.get("options") or {}
    say("")
    say(f"== {job['title']} ({'listening and translating' if job['kind'] == 'prepare' else 'making the video'}) ==")
    progress(1, "Downloading the original video")
    site.download(job, video)
    if job["kind"] == "prepare":
        data = analyse(video, work, job["entry"], opts.get("lang") or "auto", "", a.whisper, a.translator,
                       parse_glossary(job.get("glossary") or ""), progress)
        (work / "segments.json").write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding="utf-8")
        site.call("POST", f"/jobs/{jid}/transcript", {k: data[k] for k in ("source_lang", "targets", "segments", "duration", "width", "height")}, timeout=300)
        say("Sent. A person now checks the translation in Course Studio → Videos.")
        return
    t = job["transcript"]
    info = probe(video)
    data = {"video": str(video), "name": job["entry"], "source_lang": t["source_lang"], "targets": t["targets"],
            "duration": info["duration"], "width": info["width"], "height": info["height"], "segments": t["segments"]}
    write_captions(work, data)
    write_transcript(work, data)
    voices = {}
    if opts.get("voice", True):
        for lang in data["targets"]:
            if lang in KOKORO_LANG:
                progress(10, f"Making the {LANG_NAMES.get(lang, lang)} voice")
                voices[lang] = synthesize(work, data, lang, opts.get("voice_name") or DEFAULT_VOICE[lang], data["duration"])
    progress(40, "Encrypting and encoding the video")
    sizes = [int(x) for x in a.sizes.split(",") if x.strip().isdigit()] if a.sizes else None
    out = encode(video, work, data, voices, job["entry"], a.original_volume, sizes)
    progress(90, "Sending the finished video to the website")
    site.upload_folder(jid, out, progress)
    site.call("POST", f"/jobs/{jid}/done", {}, timeout=300)
    shutil.rmtree(out, ignore_errors=True)
    say("Done. The video is ready to use in lessons.")


def cmd_worker(a) -> None:
    import platform
    import time
    need("ffmpeg")
    need("ffprobe")
    conf = json.loads(CONFIG.read_text(encoding="utf-8")) if CONFIG.exists() else {}
    url = a.site or conf.get("site") or ""
    key = a.key or os.environ.get("NBA_WORKER_KEY") or conf.get("key") or ""
    if not url or not key:
        sys.exit("The first time, give the website and key from Course Studio → Videos → Processing computer:\n"
                 "  lesson-ai.ps1 worker --site https://your-site --key nbw_…")
    if a.site or a.key:
        CONFIG.write_text(json.dumps({"site": url, "key": key}), encoding="utf-8")
    site = Site(url, key)
    hello = site.call("POST", "/hello", {"name": platform.node(), "version": VERSION}) or {}
    site.chunk = int(hello.get("chunk") or site.chunk)
    say(f"Connected to {hello.get('site') or url}. Waiting for videos… (press Ctrl+C to stop)")
    quiet = 0
    while True:
        try:
            job = site.call("POST", "/next", {})
        except RuntimeError as e:
            say(f"  {e}")
            job = None
        if not job:
            if a.once:
                return
            quiet += 1
            if quiet % 30 == 0:
                site.call("POST", "/hello", {"name": platform.node(), "version": VERSION})
            time.sleep(a.every)
            continue
        quiet = 0
        try:
            run_job(site, job, a)
        except KeyboardInterrupt:
            site.call("POST", f"/jobs/{job['id']}/fail", {"message": "Stopped on the processing computer."})
            raise
        except BaseException as e:  # noqa: BLE001 - report every failure to the website
            if isinstance(e, SystemExit) and ("refused the key" in str(e) or not str(e)):
                raise
            import traceback
            traceback.print_exc()
            try:
                site.call("POST", f"/jobs/{job['id']}/fail", {"message": f"{type(e).__name__}: {e}"[:1500]})
            except Exception:  # noqa: BLE001
                pass
        if a.once:
            return


def main() -> None:
    p = argparse.ArgumentParser(description="Transcripts, translation and a second spoken language for lesson videos.")
    sub = p.add_subparsers(dest="cmd", required=True)

    def prep_args(sp):
        sp.add_argument("video")
        sp.add_argument("--name", help="folder name (default: from the file name)")
        sp.add_argument("--lang", default="auto", help="spoken language: auto, en or hi")
        sp.add_argument("--to", default="", help="languages to add, e.g. hi (default: Hindi for English videos, English for Hindi videos)")
        sp.add_argument("--whisper", default="large-v3-turbo", help="Whisper model: large-v3-turbo (default), large-v3 (best, slow), medium, small (fast)")
        sp.add_argument("--translator", default="madlad", choices=sorted(TRANSLATORS), help="madlad (best) or opus (fast)")

    def build_args(sp):
        sp.add_argument("--voice", help="Kokoro voice, e.g. hf_alpha, hf_beta (women) or hm_omega, hm_psi (men)")
        sp.add_argument("--no-voice", action="store_true", help="captions only, no second spoken language")
        sp.add_argument("--original-volume", type=float, default=0.12, help="how loud the original sound stays under the new voice (0–1)")
        sp.add_argument("--sizes", default="", help="picture sizes to make, e.g. 360,540,720 (default; 1080 is added for Full HD videos)")

    prep_args(sub.add_parser("prepare", help="transcribe and translate, then stop for review"))
    b = sub.add_parser("build", help="make the voice and the protected video folder")
    b.add_argument("name")
    build_args(b)
    al = sub.add_parser("all", help="prepare and build without stopping for review")
    prep_args(al)
    build_args(al)
    w = sub.add_parser("worker", help="work for the website: take uploaded videos from Course Studio and process them")
    w.add_argument("--site", help="the website address, e.g. https://nirogbhumi.com (remembered after the first time)")
    w.add_argument("--key", help="the key from Course Studio → Videos → Processing computer (remembered)")
    w.add_argument("--once", action="store_true", help="do one job (or none) and stop")
    w.add_argument("--every", type=int, default=20, help="seconds between checks for new videos")
    w.add_argument("--whisper", default="large-v3-turbo")
    w.add_argument("--translator", default="madlad", choices=sorted(TRANSLATORS))
    w.add_argument("--original-volume", type=float, default=0.12)
    w.add_argument("--sizes", default="")
    a = p.parse_args()
    os.environ.setdefault("HF_HUB_DISABLE_TELEMETRY", "1")
    if a.cmd == "worker":
        cmd_worker(a)
    elif a.cmd == "prepare":
        cmd_prepare(a)
    elif a.cmd == "build":
        cmd_build(a)
    else:
        work = cmd_prepare(a)
        a.name = work.name
        cmd_build(a)


if __name__ == "__main__":
    main()
