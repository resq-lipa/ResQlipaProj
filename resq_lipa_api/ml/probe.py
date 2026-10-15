"""Quick check of the trained model on hand-picked descriptions.

Usage: python ml/probe.py [extra descriptions...]
Prints the predicted category and confidence for each, so obvious mistakes
(test inputs, electrocution vs. power outage) are easy to spot after retraining.
"""
import os
import pickle
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from train_model import normalize_text  # noqa: E402  (same preprocessing as predict.py)

PROBES = [
    "may nakuryente dito sa tabi ng poste. tulong po",
    "nakuryente yung tatay ko habang nag aayos ng wire",
    "na-electrocute po yung lineman sa poste",
    "someone got electrocuted near the transformer",
    "walang kuryente dito samin since kaninang umaga",
    "brownout po buong barangay",
    "description",
    "Description",
    "test",
    "testing lang po",
    "hello",
    "asdfgh",
    "sample report",
    "lorem ipsum dolor sit amet",
    "ito ay isang test report",
    "Describe what happened in detail",
    "may sunog sa bahay malapit sa simbahan",
    "nabangga ang motor sa kanto",
    "may nawawalang bata dito",
    "baha na hanggang tuhod",
    "may nagnanakaw ng motor",
    "lumindol ng malakas",
]


def main():
    base = os.path.dirname(os.path.abspath(__file__))
    with open(os.path.join(base, "model.pkl"), "rb") as f:
        model = pickle.load(f)
    texts = PROBES + sys.argv[1:]
    for text in texts:
        clean = normalize_text(text)
        label = model.predict([clean])[0]
        conf = max(model.predict_proba([clean])[0])
        print(f"{conf:6.1%}  {label:<20}  {text}")


if __name__ == "__main__":
    main()
