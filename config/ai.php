<?php

return [
    /*
    | Runner K-Means: "fake" untuk tes dan demo tanpa Python, "python" untuk skrip ai/kmeans_cluster.py.
    */
    'runner' => env('AI_RUNNER', 'python'),

    'python_bin' => env('PYTHON_BIN', 'python'),

    /* Batas waktu skrip (detik). PRD §9.6: lebih dari 120 detik = TIMEOUT. */
    'timeout' => (int) env('AI_TIMEOUT', 120),

    /* Simpan file input sementara untuk diagnosis. */
    'keep_tmp' => (bool) env('AI_KEEP_TMP', false),
];
