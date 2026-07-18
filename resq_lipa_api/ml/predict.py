import sys
import json
import pickle
import os

model_path = os.path.join(os.path.dirname(__file__), 'model.pkl')

with open(model_path, 'rb') as f:
    model = pickle.load(f)

text = sys.argv[1]
prediction = model.predict([text])[0]
probabilities = model.predict_proba([text])[0]
confidence = float(max(probabilities))

print(json.dumps({
    'category': prediction,
    'confidence': round(confidence, 4),
}))#