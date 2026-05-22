import json
from google.cloud import vision
import re

# ----------------------
# LOAD INPUT DATA
# ----------------------
with open("input.json", "r") as f:
    data = json.load(f)

image_path   = data["image"]
doctors      = data["doctors"]      # list of {name, registration_id}
hospitals    = data["hospitals"]    # list of strings (optional bonus check)
medicines_db = data["medicines"]    # list of strings

# ----------------------
# GOOGLE OCR
# ----------------------
client = vision.ImageAnnotatorClient()

with open(image_path, "rb") as image_file:
    content = image_file.read()

image    = vision.Image(content=content)
response = client.text_detection(image=image)
texts    = response.text_annotations
full_text = texts[0].description if texts else ""
text_lower = full_text.lower()

# Clean version for medicine matching
text_clean = text_lower.replace("-", "").replace(" ", "")


# ----------------------
# HELPER: fuzzy word match
# ----------------------
def fuzzy_match(name, text):
    """Returns True if at least half the words of 'name' appear in 'text'."""
    words = name.lower().split()
    score = sum(1 for w in words if w in text)
    return score >= max(1, len(words) // 2)


def exact_or_close(token, text):
    """Check if a token (like registration ID) appears in text (case-insensitive)."""
    token_clean = token.lower().replace("-", "").replace(" ", "")
    text_c = text.lower().replace("-", "").replace(" ", "")
    return token_clean in text_c


# ----------------------
# STEP 1 — MANDATORY: Doctor name + Registration ID
# ----------------------
doctor_match      = None
reg_id_match      = None
step1_verified    = False
cancelled         = False
cancel_reason     = ""

for doc in doctors:
    name_found = fuzzy_match(doc["name"], text_lower)
    reg_found  = exact_or_close(doc["registration_id"], text_lower) if doc.get("registration_id") else False

    if name_found and reg_found:
        doctor_match   = doc["name"]
        reg_id_match   = doc["registration_id"]
        step1_verified = True
        break

# If mandatory check fails → prescription is CANCELLED
if not step1_verified:
    if not any(fuzzy_match(d["name"], text_lower) for d in doctors):
        cancel_reason = "Doctor name not found in prescription."
    elif not any(exact_or_close(d.get("registration_id",""), text_lower) for d in doctors if d.get("registration_id")):
        cancel_reason = "Doctor's Medical Council Registration ID not found in prescription."
    else:
        cancel_reason = "Doctor name and Registration ID do not match any registered doctor."

    cancelled = True

# ----------------------
# STEP 1b — OPTIONAL: Hospital check (bonus, not mandatory)
# ----------------------
hospital_match = None
for hos in hospitals:
    if fuzzy_match(hos, text_lower):
        hospital_match = hos
        break

# ----------------------
# STEP 2 — Medicine detection (only if not cancelled)
# ----------------------
found_medicines = []

if not cancelled:
    for med in medicines_db:
        med_clean = med.lower().replace("-", "").replace(" ", "")
        if med_clean in text_clean:
            found_medicines.append(med)

# ----------------------
# STEP 3 — Dosage alerts
# ----------------------
alerts = []

for med in found_medicines:
    pattern = re.escape(med.lower()) + r".{0,15}(\d+)"
    match   = re.search(pattern, text_lower)
    if match:
        qty = int(match.group(1))
        if qty > 10:
            alerts.append(f"{med} — high dosage ({qty} units) detected. Verify manually.")

# ----------------------
# STEP 4 — Rating
# ----------------------
rating = 0

if step1_verified:
    rating += 40
    if hospital_match:
        rating += 10  # bonus for hospital match

if len(found_medicines) > 0:
    rating += 40

if len(alerts) == 0:
    rating += 10
else:
    rating -= 10

rating = max(0, min(100, rating))

# ----------------------
# FINAL OUTPUT
# ----------------------
result = {
    "step1":         bool(step1_verified),
    "cancelled":     bool(cancelled),
    "cancel_reason": cancel_reason,
    "doctor":        doctor_match,
    "registration_id": reg_id_match,
    "hospital":      hospital_match,
    "text":          full_text,
    "medicines":     found_medicines,
    "alerts":        alerts,
    "rating":        rating
}

print(json.dumps(result))