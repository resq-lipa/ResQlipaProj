import sys
import json
import pickle
import os
import re

NORMALIZATION_MAP = {
    "snog": "sunog",
    "sunoggg": "sunog",
    "apoyy": "apoy",
    "bangaa": "bangga",
    "banga": "bangga",
    "aksidente": "accident",
    "aksidenti": "accident",
    "nadulas": "injured",
    "nahimatay": "hinimatay",
    "hinimatay": "hinimatay",
    "holdapan": "holdap",
    "nakawan": "nakaw",
    "nawala": "nawawala",
    "brown out": "brownout",
    "walang ilaw": "walang kuryente",
}

def normalize_text(text):
    text = text.lower()
    text = re.sub(r"https?://\S+|www\.\S+", " ", text)
    text = re.sub(r"[^a-z0-9ñáéíóúü\s]", " ", text)
    text = re.sub(r"(.)\1{2,}", r"\1\1", text)
    text = re.sub(r"\s+", " ", text).strip()

    for source, target in NORMALIZATION_MAP.items():
        text = re.sub(rf"\b{re.escape(source)}\b", target, text)

    return text

model_path = os.path.join(os.path.dirname(__file__), 'model.pkl')

with open(model_path, 'rb') as f:
    model = pickle.load(f)

text = normalize_text(sys.argv[1])
prediction = model.predict([text])[0]
probabilities = model.predict_proba([text])[0]
confidence = float(max(probabilities))

print(json.dumps({
    'category': prediction,
    'confidence': round(confidence, 4),
}))
