import pickle
import json
import os
import re
import shutil
import pandas as pd
from sklearn.naive_bayes import MultinomialNB
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.pipeline import Pipeline, FeatureUnion
from sklearn.model_selection import train_test_split
from sklearn.metrics import classification_report, confusion_matrix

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
    text = str(text).lower()
    text = re.sub(r"https?://\S+|www\.\S+", " ", text)
    text = re.sub(r"[^a-z0-9ñáéíóúü\s]", " ", text)
    text = re.sub(r"(.)\1{2,}", r"\1\1", text)
    text = re.sub(r"\s+", " ", text).strip()

    for source, target in NORMALIZATION_MAP.items():
        text = re.sub(rf"\b{re.escape(source)}\b", target, text)

    return text

def main():
    # ── Training Data ─────────────────────────────────────────────────────────────
    # Loaded from training_data.csv (Tagalog, English, Taglish, with typos)
    base_dir = os.path.dirname(os.path.abspath(__file__))
    df = pd.read_csv(os.path.join(base_dir, "training_data.csv"))
    texts = df["text"].map(normalize_text).tolist()
    labels = df["label"].tolist()

    # ── Pipeline ──────────────────────────────────────────────────────────────────
    # Combines WORD n-grams (captures meaning/context) with CHARACTER n-grams
    # (captures typo patterns like "sunoh", "sunot" even for unseen misspellings)
    features = FeatureUnion([
        ('word', TfidfVectorizer(ngram_range=(1, 3), min_df=1, analyzer='word', sublinear_tf=True)),
        ('char', TfidfVectorizer(ngram_range=(3, 5), min_df=2, analyzer='char_wb', lowercase=True)),
    ])

    pipeline = Pipeline([
        ('features', features),
        ('clf', MultinomialNB(alpha=0.1)),
    ])

    X_train, X_test, y_train, y_test = train_test_split(
        texts, labels, test_size=0.2, random_state=42, stratify=labels
    )

    pipeline.fit(X_train, y_train)

    predictions = pipeline.predict(X_test)
    report = classification_report(y_test, predictions, output_dict=True)
    labels_sorted = sorted(df["label"].unique().tolist())
    matrix = confusion_matrix(y_test, predictions, labels=labels_sorted).tolist()

    print(classification_report(y_test, predictions))

    with open(os.path.join(base_dir, "metrics.json"), "w", encoding="utf-8") as f:
        json.dump({
            "classification_report": report,
            "labels": labels_sorted,
            "confusion_matrix": matrix,
        }, f, indent=2)

    # Save model
    model_path = os.path.join(base_dir, 'model.pkl')
    with open(model_path, 'wb') as f:
        pickle.dump(pipeline, f)

    runtime_dir = os.path.abspath(os.path.join(base_dir, "..", "storage", "app", "ml"))
    os.makedirs(runtime_dir, exist_ok=True)
    shutil.copy2(model_path, os.path.join(runtime_dir, "model.pkl"))
    shutil.copy2(os.path.join(base_dir, "predict.py"), os.path.join(runtime_dir, "predict.py"))

    print("Model saved to model.pkl and copied to storage/app/ml")


if __name__ == "__main__":
    main()
