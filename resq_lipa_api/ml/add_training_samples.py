"""Adds researcher-written samples to training_data.csv (October 2026 update).

Covers gaps found in testing:
- electrocution ("nakuryente") is a Medical Emergency, not a Power Outage;
- test, placeholder and gibberish inputs ("description", the app's own hint
  text, "lorem ipsum", keyboard mashing) are False Reports;
- a real report that starts with a field label ("Description: may sunog")
  keeps its real category;
- more everyday English, Tagalog and Taglish phrasing for every category.

Deterministic (fixed seed) and safe to re-run: rows already in the file are
skipped. Usage: python ml/add_training_samples.py, then python ml/train_model.py
"""
import csv
import os
import random

random.seed(20261015)

BASE = os.path.dirname(os.path.abspath(__file__))
CSV_PATH = os.path.join(BASE, "training_data.csv")

PLACES = [
    "sa tabi ng poste", "sa kanto", "sa harap ng bahay namin", "malapit sa palengke", "sa may simbahan",
    "sa barangay hall", "dito sa amin", "sa purok 3", "sa sitio namin", "sa may highway", "sa tapat ng school",
    "near the market", "near our house", "along the highway", "beside the chapel", "in front of the store",
    "sa likod ng bahay", "sa may tulay", "sa crossing", "sa subdivision", "sa may terminal",
]
OPENERS = ["", "", "", "tulong po ", "help ", "emergency po ", "paki responde po ", "urgent ", "ma'am sir ", "kuya ", "please help "]
CLOSERS = ["", "", "", " tulong po", " pls", " please help", " bilis po", " asap", " paki punta po", " salamat po", " po", " now"]


def typo(text):
    """Common phone typing slips: a dropped or doubled letter, or none."""
    if len(text) < 6 or random.random() < 0.6:
        return text
    i = random.randrange(1, len(text) - 1)
    if text[i] == " ":
        return text
    return text[:i] + text[i + 1:] if random.random() < 0.5 else text[:i] + text[i] + text[i:]


def dress(core):
    text = f"{random.choice(OPENERS)}{core}{random.choice(CLOSERS)}".strip()
    if random.random() < 0.25:
        text = text.upper() if random.random() < 0.3 else text.capitalize()
    if random.random() < 0.3:
        text += random.choice([".", "!", "!!", " ..."])
    return typo(text)


def fill(templates, slots, count):
    out = set()
    tries = 0
    while len(out) < count and tries < count * 40:
        tries += 1
        t = random.choice(templates)
        core = t.format(**{k: random.choice(v) for k, v in slots.items()})
        out.add(dress(core))
    return out


# ── Electrocution -> Medical Emergency ───────────────────────────────────────
ELECTRO = fill(
    [
        "may nakuryente {place}", "may nakuryente {place} {hurt}", "{who} nakuryente {place}",
        "nakuryente {who} habang {doing}", "{who} na-electrocute {place}", "na electrocute {who} {place}",
        "{who} got electrocuted {place}", "someone got electrocuted {place}", "{who} was electrocuted while {doing_en}",
        "may na-kuryente {place} {hurt}", "{who} kinuryente ng {source}", "tinamaan ng kuryente si {who}",
        "na-shock ng kuryente si {who} {hurt}", "nakoryente {who} sa {source}", "nakuryente sa {source} si {who}",
        "{who} hinawakan yung {source} tapos nakuryente", "electric shock {who} {place} {hurt}",
        "{who} electrocuted by a {source_en} {hurt_en}", "may tao na nakuryente {place} hindi gumagalaw",
        "nakuryente po {who}, {hurt}", "{who} nakuryente sa saksakan {hurt}",
    ],
    {
        "place": PLACES,
        "who": ["si tatay", "yung lineman", "ang kapitbahay namin", "yung bata", "si kuya", "isang lalaki", "yung electrician",
                "my father", "a worker", "the lineman", "a child", "si lolo", "yung tricycle driver", "ang kasama ko"],
        "doing": ["nag-aayos ng wire", "umaakyat sa poste", "nagkakabit ng ilaw", "naglilinis ng bubong", "nag aayos ng linya", "nagkukumpuni ng saksakan"],
        "doing_en": ["fixing the wires", "climbing the post", "installing lights", "repairing an outlet"],
        "source": ["live wire", "kable", "poste", "transformer", "saksakan", "linya ng kuryente", "extension"],
        "source_en": ["live wire", "power line", "transformer", "loose cable"],
        "hurt": ["walang malay", "hindi makahinga", "may sunog sa kamay", "nanginginig", "bagsak sa lupa", "kailangan ng ambulansya", "", ""],
        "hurt_en": ["unconscious", "not breathing", "with burns", "needs an ambulance", ""],
    },
    900,
)

# Power cuts stay Power Outage (contrast for the model).
OUTAGE = fill(
    [
        "walang kuryente {place}", "brownout {place} {since}", "nawalan ng kuryente {place} {since}", "power outage {place} {since_en}",
        "no electricity {place} {since_en}", "patay ang ilaw sa buong {area}", "{since} walang kuryente", "blackout po {place}",
        "may pumutok sa poste tapos nawalan ng kuryente {place}", "walang power dito {since}",
    ],
    {
        "place": PLACES,
        "area": ["barangay", "street", "subdivision", "purok", "sitio"],
        "since": ["kanina pa", "simula umaga", "mula kagabi", "ilang oras na", "since 3pm"],
        "since_en": ["since this morning", "for hours", "since last night", "since 3pm"],
    },
    300,
)

# ── Test, placeholder and gibberish inputs -> False Report ───────────────────
PLACEHOLDERS = [
    "description", "desc", "describe", "describe what happened", "describe what happened in detail",
    "describe what happened in detail...", "describe the incident", "incident description", "report description",
    "my description", "description here", "enter description", "type here", "type your report here", "details",
    "details here", "write here", "sample", "sample report", "sample description", "sample lang", "demo", "demo report",
    "dummy", "dummy text", "dummy report", "placeholder", "lorem ipsum", "lorem ipsum dolor sit amet",
    "lorem ipsum dolor sit amet consectetur", "test", "testing", "test test", "testing testing", "test 123", "test report",
    "this is a test", "this is a test report", "just a test", "testing the app", "trying the app", "first report test",
    "test lang", "test lang po", "pa test", "pa-test lang", "pa try", "pa-try lang po", "try lang", "subukan lang",
    "check lang", "checking lang po", "eto ba yun", "paano gamitin to", "panu to", "pano to gamitin", "di ko alam ilalagay",
    "ewan", "kahit ano", "random", "random text", "hello", "hello po", "hi", "hi po", "good morning", "ok", "okay",
    "wala", "wala lang", "none", "n a", "na", "123", "123456", "abc", "abcd", "qwerty", "asdf", "asdfgh", "zxcv",
    "haha", "hehe", "lol", "huhu", "hmm", "uhm", "yes", "no", "title", "location", "category", "name",
    "report", "report po", "incident",
]
# Words like "help", "tulong" or "emergency" are left out on purpose: someone in
# real trouble may type only that, and a confident False Report is auto-dismissed.


def gibberish():
    kind = random.random()
    if kind < 0.35:
        return "".join(random.choice("asdfghjklqwertyuiopzxcvbnm") for _ in range(random.randint(4, 12)))
    if kind < 0.55:
        row = random.choice(["qwertyuiop", "asdfghjkl", "zxcvbnm"])
        start = random.randrange(0, len(row) - 3)
        return row[start:start + random.randint(3, len(row) - start)] * random.randint(1, 2)
    if kind < 0.7:
        return random.choice("abcdefghjklmnoprstuvwxyz") * random.randint(3, 8)
    if kind < 0.85:
        return " ".join("".join(random.choice("asdfjklqweruio") for _ in range(random.randint(2, 6))) for _ in range(random.randint(2, 4)))
    return "".join(random.choice("0123456789") for _ in range(random.randint(3, 8)))


FALSE = set()
for p in PLACEHOLDERS:
    for variant in {p, p.capitalize(), p.upper(), p + " po", p + ".", p + " lang", p + "!!"}:
        FALSE.add(variant)
while len(FALSE) < 2600:
    FALSE.add(random.choice([gibberish(), gibberish() + " " + gibberish(), dress(random.choice(PLACEHOLDERS)), dress(gibberish())]))

# ── Real reports that start with a field label keep their category ───────────
REAL = {
    "Fire": ["may sunog sa bahay {place}", "nasusunog ang tindahan {place}", "fire {place} malaki na apoy", "makapal na usok galing sa bahay {place}"],
    "Accident": ["nabangga ang motor {place}", "banggaan ng jeep at tricycle {place}", "car accident {place} may sugatan", "naaksidente yung motor {place}"],
    "Medical Emergency": ["may hinimatay {place}", "inatake sa puso si lolo {place}", "someone collapsed {place}", "may duguan na lalaki {place}"],
    "Crime / Theft": ["may nagnakaw ng motor {place}", "na-holdap kami {place}", "may akyat bahay {place}", "someone stole a bag {place}"],
    "Flood": ["baha na {place} hanggang tuhod", "binabaha ang kalsada {place}", "flooding {place} hindi madaanan", "tumataas ang tubig {place}"],
    "Traffic Obstruction": ["sobrang traffic {place} may nakaharang", "may natumbang puno sa kalsada {place}", "road blocked {place}", "barado ang daan {place}"],
    "Power Outage": ["walang kuryente {place}", "brownout {place} kanina pa", "power outage {place}", "nawalan ng ilaw {place}"],
    "Missing Person": ["may nawawalang bata {place}", "hindi pa umuuwi si lola kahapon pa", "missing person {place} last seen kahapon", "nawawala ang kapatid ko"],
    "Earthquake": ["lumindol ng malakas {place}", "may lindol may bitak ang pader", "strong earthquake {place}", "yumanig ang lupa {place}"],
    "Natural Disaster": ["landslide {place}", "gumuho ang lupa {place}", "malakas na bagyo nasira ang bubong", "typhoon damage {place}"],
    "Hazardous Material": ["may tagas ng gas {place}", "amoy gas {place}", "chemical spill {place}", "may tumagas na kemikal {place}"],
}
LABELS = ["Description: ", "description - ", "Details: ", "details ", "Incident: ", "Report: ", "Desc: ", "Describe what happened: "]
PREFIXED = []
for label, cores in REAL.items():
    for _ in range(70):
        core = random.choice(cores).format(place=random.choice(PLACES))
        PREFIXED.append((typo(random.choice(LABELS) + core), label))

# ── More everyday phrasing per category ──────────────────────────────────────
EVERYDAY = {
    "Fire": ["may sunog {place}", "sunog sunog {place}", "nag-aapoy yung bahay {place}", "may usok na lumalabas sa bubong {place}",
             "fire po {place}", "the house is on fire {place}", "nasusunog po yung kusina", "may grass fire {place}", "sumabog yung tangke tapos nagliyab"],
    "Accident": ["nabangga po {place}", "may naaksidente {place}", "nadisgrasya yung motor {place}", "sumemplang yung motor {place}",
                 "motor accident {place}", "may nasagasaan {place}", "banggaan po {place} may sugatan", "tumaob yung tricycle {place}"],
    "Medical Emergency": ["may hinimatay po {place}", "nahirapan huminga si lola", "inatake po {place}", "may nahulog sa hagdan dumudugo ulo",
                          "need ambulance {place}", "nanganganak na po yung kapitbahay namin", "may nalason na bata", "nakagat ng aso dumudugo"],
    "Crime / Theft": ["may magnanakaw {place}", "ninakawan po kami", "may nang-snatch ng cellphone {place}", "may nanloob sa bahay",
                      "holdap po {place}", "may nag-aaway na may baril {place}", "may sinaksak {place}", "stolen motorcycle {place}"],
    "Flood": ["baha po {place}", "lubog na sa baha {place}", "pumapasok na tubig sa bahay", "flooded {place}",
              "hanggang bewang na baha {place}", "umapaw ang ilog {place}", "baha na sa loob ng bahay namin"],
    "Traffic Obstruction": ["traffic po {place} may nakaharang", "may nakaparadang truck sa gitna ng daan", "sarado ang kalsada {place}",
                            "may bumagsak na poste sa daan {place}", "heavy traffic {place} stalled jeep", "may nakahambalang na kahoy sa kalsada"],
    "Power Outage": ["walang kuryente po {place}", "brownout na naman {place}", "nawalan ng kuryente buong street", "no power {place}",
                     "patay lahat ng ilaw {place}", "may pumutok na transformer wala nang kuryente"],
    "Missing Person": ["nawawala po anak ko", "hindi makita si lolo {place}", "missing child {place}", "hinahanap namin ang kapatid ko",
                       "may batang naliligaw {place}", "hindi pa nakakauwi yung anak ko since kahapon"],
    "Earthquake": ["lumindol po {place}", "may lindol", "earthquake {place}", "nag-crack ang pader dahil sa lindol",
                   "gumalaw ang bahay lumindol", "malakas na lindol may bumagsak na gamit"],
    "Natural Disaster": ["landslide po {place}", "gumuho ang lupa sa bundok {place}", "nasira ng bagyo ang bahay", "may buhawi {place}",
                         "strong winds tore the roof {place}", "pagguho ng lupa {place}"],
    "Hazardous Material": ["amoy gas po {place}", "may tagas ng lpg {place}", "gas leak {place}", "may chemical na tumapon {place}",
                           "nakakahilo na amoy galing sa pabrika", "may tumutulong langis at kemikal sa kalsada"],
}
DAILY = []
for label, cores in EVERYDAY.items():
    for text in fill(cores, {"place": PLACES}, 150):
        DAILY.append((text, label))


def main():
    with open(CSV_PATH, encoding="utf-8", newline="") as f:
        existing = {row["text"].strip().lower() for row in csv.DictReader(f)}

    rows = (
        [(t, "Medical Emergency") for t in ELECTRO]
        + [(t, "Power Outage") for t in OUTAGE]
        + [(t, "False Report") for t in FALSE]
        + PREFIXED
        + DAILY
    )
    new, seen = [], set(existing)
    for text, label in rows:
        key = text.strip().lower()
        if key and key not in seen:
            seen.add(key)
            new.append((text.strip(), label))

    with open(CSV_PATH, "a", encoding="utf-8", newline="") as f:
        writer = csv.writer(f)
        for text, label in new:
            writer.writerow([text, label])

    counts = {}
    for _, label in new:
        counts[label] = counts.get(label, 0) + 1
    print(f"Added {len(new)} samples:")
    for label, n in sorted(counts.items()):
        print(f"  {label}: {n}")


if __name__ == "__main__":
    main()
