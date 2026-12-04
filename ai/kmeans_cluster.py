"""K-Means clustering untuk beban harian bengkel (FEAT-09).

Kontrak I/O: schema_version 1.0. Input JSON lewat --input, output satu objek JSON di stdout.
Exit code: 0 sukses, 3 INVALID_INPUT, 4 galat domain (INSUFFICIENT_DATA / ZERO_VARIANCE), 1 tak terduga.
"""

import argparse
import json
import sys

import numpy as np
import sklearn
from sklearn.cluster import KMeans
from sklearn.metrics import silhouette_samples, silhouette_score
from sklearn.preprocessing import StandardScaler

SCRIPT_VERSION = "1.0.0"
SCHEMA_VERSION = "1.0"

EXIT_OK = 0
EXIT_UNEXPECTED = 1
EXIT_INVALID_INPUT = 3
EXIT_DOMAIN = 4


class KMeansError(Exception):
    def __init__(self, exit_code: int, error_code: str, message: str, details: dict | None = None) -> None:
        super().__init__(message)
        self.exit_code = exit_code
        self.error_code = error_code
        self.message = message
        self.details = details or {}


def select_k(scores: dict[int, float], tie_tolerance: float) -> tuple[int, str]:
    """Skor mirip → k terkecil (PRD §9.5). Mengembalikan (k terpilih, alasan)."""
    best = max(scores.values())
    k_terpilih = min(k for k, s in scores.items() if best - s <= tie_tolerance)
    alasan = "max_silhouette" if k_terpilih == max(scores, key=scores.get) else "tie_smaller_k"
    return k_terpilih, alasan


def validate(payload: dict) -> None:
    if payload.get("schema_version") != SCHEMA_VERSION:
        raise KMeansError(EXIT_INVALID_INPUT, "INVALID_INPUT", "schema_version tidak didukung")
    for kunci in ("params", "feature_names", "points"):
        if kunci not in payload:
            raise KMeansError(EXIT_INVALID_INPUT, "INVALID_INPUT", f"field '{kunci}' tidak ada")
    jumlah_fitur = len(payload["feature_names"])
    for titik in payload["points"]:
        if len(titik.get("values", [])) != jumlah_fitur:
            raise KMeansError(EXIT_INVALID_INPUT, "INVALID_INPUT", f"jumlah nilai titik {titik.get('id')} tidak sama dengan fitur")


def run(payload: dict) -> dict:
    validate(payload)
    params = payload["params"]
    min_points = int(params["min_points"])
    n = len(payload["points"])

    if n < min_points:
        raise KMeansError(
            EXIT_DOMAIN,
            "INSUFFICIENT_DATA",
            f"n_points={n} < min_points={min_points}",
            {"n_points": n, "min_points": min_points},
        )

    nama = payload["feature_names"]
    X = np.array([titik["values"] for titik in payload["points"]], dtype=float)

    std = X.std(axis=0, ddof=0)
    dibuang = [nama[i] for i in range(len(nama)) if std[i] == 0]
    dipakai = [i for i in range(len(nama)) if std[i] != 0]
    if len(dipakai) < 2:
        raise KMeansError(
            EXIT_DOMAIN,
            "ZERO_VARIANCE",
            "fitur tersisa kurang dari 2",
            {"dropped_features": dibuang},
        )

    Xp = X[:, dipakai]
    scaler = StandardScaler(with_mean=True, with_std=True)
    Z = scaler.fit_transform(Xp)

    k_max = min(int(params["k_max"]), n - 1)
    k_min = int(params["k_min"])
    scores: dict[int, float] = {}
    inersia: dict[int, float] = {}
    model_per_k: dict[int, KMeans] = {}
    for k in range(k_min, k_max + 1):
        model = KMeans(n_clusters=k, n_init=int(params["n_init"]), random_state=int(params["random_state"]), max_iter=int(params["max_iter"]))
        label = model.fit_predict(Z)
        scores[k] = float(silhouette_score(Z, label))
        inersia[k] = float(model.inertia_)
        model_per_k[k] = model

    tie = float(params["tie_tolerance"])
    k_terpilih, alasan = select_k(scores, tie)
    model = model_per_k[k_terpilih]
    label = model.labels_
    silhouette = scores[k_terpilih]
    sampel = silhouette_samples(Z, label)

    kualitas = "weak" if silhouette < float(params["weak_threshold"]) else "ok"

    mean_asli = scaler.mean_
    skala_asli = scaler.scale_
    pusat_scaled = model.cluster_centers_

    centroid = []
    for c in range(k_terpilih):
        anggota = np.where(label == c)[0]
        raw_fitur = Xp[anggota].mean(axis=0)
        centroid.append({
            "cluster_index": c,
            "member_count": int(len(anggota)),
            "scaled": [round(float(v), 4) for v in pusat_scaled[c]],
            "raw": [round(float(v), 4) for v in raw_fitur],
        })

    jarak = np.linalg.norm(Z - pusat_scaled[label], axis=1)
    outlier_z = float(params["outlier_z"])
    is_outlier = np.any(np.abs(Z) > outlier_z, axis=1)

    labels = []
    for i, titik in enumerate(payload["points"]):
        labels.append({
            "id": titik["id"],
            "cluster_index": int(label[i]),
            "silhouette_sample": round(float(sampel[i]), 4),
            "distance_to_centroid": round(float(jarak[i]), 4),
            "is_outlier": bool(is_outlier[i]),
        })

    korelasi = np.corrcoef(Xp, rowvar=False)
    korelasi = np.atleast_2d(korelasi)

    return {
        "schema_version": SCHEMA_VERSION,
        "status": "ok",
        "script_version": SCRIPT_VERSION,
        "sklearn_version": sklearn.__version__,
        "n_points": n,
        "used_features": [nama[i] for i in dipakai],
        "dropped_features": dibuang,
        "scaler": {
            "mean": [round(float(v), 4) for v in mean_asli],
            "scale": [round(float(v), 4) for v in skala_asli],
        },
        "k_scores": [{"k": k, "silhouette": round(scores[k], 4), "inertia": round(inersia[k], 4)} for k in scores],
        "selected_k": int(k_terpilih),
        "selection_reason": alasan,
        "silhouette": round(float(silhouette), 4),
        "quality_flag": kualitas,
        "centroids": centroid,
        "labels": labels,
        "correlation": [[round(float(v), 4) for v in baris] for baris in korelasi],
        "warnings": [],
    }


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="K-Means clustering FEAT-09")
    parser.add_argument("--input", required=True, help="path file JSON input")
    args = parser.parse_args(argv)

    try:
        with open(args.input, encoding="utf-8") as berkas:
            payload = json.load(berkas)
    except (OSError, json.JSONDecodeError) as galat:
        print(json.dumps({"schema_version": SCHEMA_VERSION, "status": "error", "error_code": "INVALID_INPUT", "message": str(galat), "details": {}}, ensure_ascii=False))
        return EXIT_INVALID_INPUT

    try:
        hasil = run(payload)
    except KMeansError as galat:
        print(json.dumps({"schema_version": SCHEMA_VERSION, "status": "error", "error_code": galat.error_code, "message": galat.message, "details": galat.details}, ensure_ascii=False))
        return galat.exit_code
    except Exception as galat:  # noqa: BLE001
        print(json.dumps({"schema_version": SCHEMA_VERSION, "status": "error", "error_code": "UNEXPECTED", "message": str(galat), "details": {}}, ensure_ascii=False))
        return EXIT_UNEXPECTED

    print(json.dumps(hasil, ensure_ascii=False, allow_nan=False))
    return EXIT_OK


if __name__ == "__main__":
    sys.exit(main())
