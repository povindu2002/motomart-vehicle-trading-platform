import os
import sys
import json
import mysql.connector
import numpy as np

from sklearn.metrics.pairwise import cosine_similarity

from tensorflow.keras.applications.mobilenet_v2 import (
    MobileNetV2,
    preprocess_input
)

from tensorflow.keras.preprocessing import image

# =========================
# LOAD MODEL
# =========================
model = MobileNetV2(
    weights='imagenet',
    include_top=False,
    pooling='avg'
)

# =========================
# EXTRACT FEATURES
# =========================
def extract_features(img_path):

    img = image.load_img(
        img_path,
        target_size=(224, 224)
    )

    img_array = image.img_to_array(img)

    img_array = np.expand_dims(img_array, axis=0)

    img_array = preprocess_input(img_array)

    features = model.predict(
        img_array,
        verbose=0
    )

    return features.flatten()

# =========================
# MAIN
# =========================
try:

    image_path = sys.argv[1]

    # Extract uploaded image vector
    query_vector = extract_features(image_path)

    # =========================
    # MYSQL CONNECTION
    # =========================
    conn = mysql.connector.connect(
        host="localhost",
        user="root",
        password="",
        database="motomart1"
    )

    cursor = conn.cursor(dictionary=True)

    cursor.execute("""
        SELECT vehicle_id, feature_vector
        FROM image_features
    """)

    rows = cursor.fetchall()

    results = []

    for row in rows:

        db_vector = np.array(
            json.loads(row['feature_vector'])
        )

        similarity = cosine_similarity(
            [query_vector],
            [db_vector]
        )[0][0]

        results.append({
            "vehicle_id": row['vehicle_id'],
            "similarity": float(similarity)
        })

    # Sort highest similarity first
    results = sorted(
        results,
        key=lambda x: x['similarity'],
        reverse=True
    )

    # Return top 10
    print(json.dumps(results[:10]))

except Exception as e:

    print(json.dumps({
        "error": str(e)
    }))