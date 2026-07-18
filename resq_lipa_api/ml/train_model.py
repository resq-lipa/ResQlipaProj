import pickle
import pandas as pd
from sklearn.naive_bayes import MultinomialNB
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.pipeline import Pipeline, FeatureUnion
from sklearn.model_selection import train_test_split
from sklearn.metrics import classification_report

# ── Training Data ─────────────────────────────────────────────────────────────
# Loaded from training_data.csv (Tagalog, English, Taglish, with typos)
df = pd.read_csv("training_data.csv")
texts = df["text"].astype(str).tolist()
labels = df["label"].tolist()

# ── Pipeline ──────────────────────────────────────────────────────────────────
# Combines WORD n-grams (captures meaning/context) with CHARACTER n-grams
# (captures typo patterns like "sunoh", "sunot" even for unseen misspellings)
features = FeatureUnion([
    ('word', TfidfVectorizer(ngram_range=(1, 2), min_df=1, analyzer='word', lowercase=True)),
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

print(classification_report(y_test, pipeline.predict(X_test)))

# Save model
with open('model.pkl', 'wb') as f:
    pickle.dump(pipeline, f)

print("Model saved to model.pkl")