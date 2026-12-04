import json
import subprocess
import sys
from pathlib import Path

import numpy as np
import pytest

AI_DIR = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(AI_DIR))

import kmeans_cluster as km  # noqa: E402

FIXTURE = AI_DIR / "tests" / "fixtures" / "blobs.json"
GROUPS = json.loads((AI_DIR / "tests" / "fixtures" / "blobs_groups.json").read_text())


def muat_fixture() -> dict:
    return json.loads(FIXTURE.read_text(encoding="utf-8"))


def jalankan(payload: dict, tmp_path: Path) -> tuple[int, dict]:
    berkas = tmp_path / "input.json"
    berkas.write_text(json.dumps(payload), encoding="utf-8")
    proses = subprocess.run(
        [sys.executable, str(AI_DIR / "kmeans_cluster.py"), "--input", str(berkas)],
        capture_output=True,
        text=True,
        timeout=120,
    )
    return proses.returncode, json.loads(proses.stdout)


def test_blobs_selects_k3():
    payload = muat_fixture()
    hasil = km.run(payload)
    assert hasil["selected_k"] == 3
    assert hasil["silhouette"] > 0.7  # AC-09-5


def test_same_blob_same_cluster():
    hasil = km.run(muat_fixture())
    label = [titik["cluster_index"] for titik in hasil["labels"]]
    for grup in set(GROUPS):
        anggota = {label[i] for i, g in enumerate(GROUPS) if g == grup}
        assert len(anggota) == 1, f"blob {grup} terpecah ke cluster {anggota}"


def test_tie_prefers_smaller_k():
    skor = {2: 0.560, 3: 0.570, 4: 0.555, 5: 0.410}
    k, alasan = km.select_k(skor, tie_tolerance=0.02)
    assert k == 2
    assert alasan == "tie_smaller_k"


def test_weak_flag_below_025():
    rng = np.random.default_rng(1)
    titik = [
        {"id": f"u{i}", "values": rng.uniform(0, 1, 5).tolist()}
        for i in range(40)
    ]
    payload = muat_fixture()
    payload["points"] = titik
    hasil = km.run(payload)
    assert hasil["quality_flag"] == "weak"


def test_zero_variance_feature_dropped():
    payload = muat_fixture()
    for titik in payload["points"]:
        titik["values"][4] = 6
    hasil = km.run(payload)
    assert "active_mechanic_count" in hasil["dropped_features"]
    assert "active_mechanic_count" not in hasil["used_features"]


def test_insufficient_exit_4(tmp_path):
    payload = muat_fixture()
    payload["points"] = payload["points"][:12]
    kode, hasil = jalankan(payload, tmp_path)
    assert kode == 4
    assert hasil["error_code"] == "INSUFFICIENT_DATA"


def test_invalid_json_exit_3(tmp_path):
    berkas = tmp_path / "rusak.json"
    berkas.write_text("{ bukan json", encoding="utf-8")
    proses = subprocess.run(
        [sys.executable, str(AI_DIR / "kmeans_cluster.py"), "--input", str(berkas)],
        capture_output=True,
        text=True,
        timeout=60,
    )
    assert proses.returncode == 3
    assert json.loads(proses.stdout)["error_code"] == "INVALID_INPUT"


def test_output_schema_keys():
    hasil = km.run(muat_fixture())
    wajib = {
        "schema_version", "status", "script_version", "sklearn_version", "n_points",
        "used_features", "dropped_features", "scaler", "k_scores", "selected_k",
        "selection_reason", "silhouette", "quality_flag", "centroids", "labels", "correlation", "warnings",
    }
    assert wajib.issubset(hasil.keys())
    assert hasil["schema_version"] == "1.0"


def test_reproducible():
    a = km.run(muat_fixture())
    b = km.run(muat_fixture())
    assert [t["cluster_index"] for t in a["labels"]] == [t["cluster_index"] for t in b["labels"]]
    assert a["selected_k"] == b["selected_k"]
