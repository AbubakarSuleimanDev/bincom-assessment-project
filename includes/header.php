<?php
if (!defined('BINCOM_APP')) {
    define('BINCOM_APP', true);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delta State Electoral Dashboard — 2011 Announced Results</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/ledger.css">
</head>
<body>
<div class="ledger-shell">

    <header class="masthead">
        <div>
            <p class="masthead-kicker">INEC Archive · Delta State (State ID 25)</p>
            <h1>Electoral Results Dashboard</h1>
        </div>
        <div class="masthead-meta">
            <span>2011 General Elections</span>
            <span class="meta-dot">•</span>
            <span>Announced Results Ledger</span>
        </div>
    </header>

    <nav class="ledger-tabs" role="tablist" aria-label="Assessment Sections">
        <button type="button" class="ledger-tab active" role="tab" aria-selected="true"
                aria-controls="tab-q1" id="btn-q1" data-tab="q1">
            <span class="tab-num">01</span> Polling Unit Result Sheet
        </button>
        <button type="button" class="ledger-tab" role="tab" aria-selected="false"
                aria-controls="tab-q2" id="btn-q2" data-tab="q2">
            <span class="tab-num">02</span> LGA Collation
        </button>
        <button type="button" class="ledger-tab" role="tab" aria-selected="false"
                aria-controls="tab-q3" id="btn-q3" data-tab="q3">
            <span class="tab-num">03</span> Enter Polling Unit Results
        </button>
    </nav>

    <main>