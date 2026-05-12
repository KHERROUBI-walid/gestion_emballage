```php
<?php
/*
=====================================================
PLAN GARE PEV2 - VERSION SINGLE FILE
Technos : PHP + HTML + CSS + JS
Mobile First
=====================================================

UTILISATION :
- Enregistrer en : plan-gare.php
- Ouvrir :
    plan-gare.php

- Recherche directe :
    plan-gare.php?search=8995

=====================================================
*/

$emballages = [
    [
        'ref' => '8995',
        'zone' => 'A',
        'x' => 1570,
        'y' => 70,
        'orientation' => 'vertical',
        'parking' => 'P1'
    ],

    [
        'ref' => '8996',
        'zone' => 'A',
        'x' => 1670,
        'y' => 70,
        'orientation' => 'vertical',
        'parking' => 'P1'
    ],

    [
        'ref' => '8910',
        'zone' => 'B',
        'x' => 1180,
        'y' => 70,
        'orientation' => 'vertical',
        'parking' => 'P4'
    ],

    [
        'ref' => '8920',
        'zone' => 'C',
        'x' => 760,
        'y' => 70,
        'orientation' => 'vertical',
        'parking' => 'P7'
    ],

    [
        'ref' => '8930',
        'zone' => 'D',
        'x' => 280,
        'y' => 70,
        'orientation' => 'vertical',
        'parking' => 'P10'
    ]
];

/*
=====================================================
GÉNÉRATION AUTOMATIQUE
EMPLACEMENTS UNIQUEMENT SUR LES BORDS RÉELS
=====================================================

RÈGLES :

ZONE A :
- haut
- droite
- bas
PAS gauche

ZONE B :
- haut
- bas
PAS gauche
PAS droite

ZONE C :
- haut
- bas
PAS gauche
PAS droite

ZONE D :
- haut
- gauche
- bas
PAS droite
=====================================================
*/

$zones = [
    'D' => ['x'=>40,'y'=>120,'w'=>420,'h'=>760],
    'C' => ['x'=>500,'y'=>120,'w'=>420,'h'=>760],
    'B' => ['x'=>960,'y'=>120,'w'=>420,'h'=>760],
    'A' => ['x'=>1420,'y'=>120,'w'=>420,'h'=>760],
];

$count = 1;

foreach($zones as $zoneName => $z){

    /* =========================
       HAUT
    ========================= */

    for($i=0;$i<12;$i++){

        $emballages[] = [
            'ref' => 'VIDE-'.$count,
            'zone' => $zoneName,
            'x' => $z['x'] + 30 + ($i * 30),
            'y' => 70,
            'orientation' => 'vertical',
            'parking' => 'P'.rand(1,12),
            'empty' => true
        ];

        $count++;
    }

    /* =========================
       BAS
    ========================= */

    for($i=0;$i<12;$i++){

        $emballages[] = [
            'ref' => 'VIDE-'.$count,
            'zone' => $zoneName,
            'x' => $z['x'] + 30 + ($i * 30),
            'y' => 920,
            'orientation' => 'vertical',
            'parking' => 'P'.rand(1,12),
            'empty' => true
        ];

        $count++;
    }

    /* =========================
       GAUCHE
       UNIQUEMENT ZONE D
    ========================= */

    if($zoneName === 'D'){

        for($i=0;$i<10;$i++){

            $emballages[] = [
                'ref' => 'VIDE-'.$count,
                'zone' => $zoneName,
                'x' => $z['x'] - 10,
                'y' => 180 + ($i * 55),
                'orientation' => 'horizontal',
                'parking' => 'P'.rand(1,12),
                'empty' => true
            ];

            $count++;
        }
    }

    /* =========================
       DROITE
       UNIQUEMENT ZONE A
    ========================= */

    if($zoneName === 'A'){

        for($i=0;$i<10;$i++){

            $emballages[] = [
                'ref' => 'VIDE-'.$count,
                'zone' => $zoneName,
                'x' => $z['x'] + 390,
                'y' => 180 + ($i * 55),
                'orientation' => 'horizontal',
                'parking' => 'P'.rand(1,12),
                'empty' => true
            ];

            $count++;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Plan Gare PEV2</title>

<style>
*{
    box-sizing:border-box;
}

html,body{
    margin:0;
    height:100%;
    overflow:hidden;
    font-family:Arial, Helvetica, sans-serif;
    background:#edf1f5;
}

.topbar{
    position:fixed;
    top:0;
    left:0;
    right:0;
    z-index:9999;
    background:white;
    padding:10px;
    border-bottom:2px solid #dfe4ea;
    box-shadow:0 2px 10px rgba(0,0,0,.08);
}

.search-row{
    display:flex;
    gap:8px;
}

.search-row input{
    flex:1;
    height:50px;
    border-radius:12px;
    border:2px solid #d0d7de;
    padding:0 16px;
    font-size:18px;
}

.search-row button{
    height:50px;
    border:none;
    background:#1976d2;
    color:white;
    border-radius:12px;
    padding:0 18px;
    font-size:16px;
    font-weight:bold;
}

.info{
    margin-top:8px;
    display:flex;
    justify-content:space-between;
    gap:10px;
    font-size:14px;
    font-weight:bold;
}

.badge{
    background:#eef4ff;
    padding:8px 12px;
    border-radius:10px;
    color:#1f4e96;
}

#viewport{
    position:absolute;
    top:110px;
    left:0;
    right:0;
    bottom:0;
    overflow:auto;
    -webkit-overflow-scrolling:touch;
}

#gare{
    position:relative;
    width:1900px;
    height:1050px;
    margin:20px;
    background:white;
    border:5px solid #222;
    border-radius:20px;

    background-image:
      linear-gradient(#f1f1f1 1px, transparent 1px),
      linear-gradient(90deg,#f1f1f1 1px, transparent 1px);

    background-size:25px 25px;
}

.zone{
    position:absolute;
    border:3px dashed #bcc3ca;
    border-radius:18px;
}

.zone-label{
    position:absolute;
    inset:0;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:72px;
    color:#d7dce1;
    font-weight:800;
}

#zoneD{
    left:40px;
    top:120px;
    width:420px;
    height:760px;
    background:#f5f0ff;
}

#zoneC{
    left:500px;
    top:120px;
    width:420px;
    height:760px;
    background:#fff6ea;
}

#zoneB{
    left:960px;
    top:120px;
    width:420px;
    height:760px;
    background:#eefbea;
}

#zoneA{
    left:1420px;
    top:120px;
    width:420px;
    height:760px;
    background:#edf5ff;
}

.fixed{
    position:absolute;
    z-index:3;
    background:white;
    border:3px solid #555;
    border-radius:14px;
    padding:14px 20px;
    font-weight:bold;
}

#bureau{
    top:110px;
    left:1250px;
}

#bac{
    top:760px;
    left:470px;
}

.marker{
    position:absolute;
    font-size:32px;
    font-weight:800;
    z-index:4;
}

#entree{
    right:10px;
    bottom:10px;
}

#sortie{
    left:10px;
    bottom:10px;
}

.train{
    position:absolute;
    background:#5ac85a;
    border-radius:12px;
    border:3px solid #2f8f2f;
}

.box{
    position:absolute;
    width:72px;
    height:34px;
    border-radius:8px;
    background:#2d89ef;
    color:white;
    font-size:10px;
    font-weight:700;
    display:flex;
    align-items:center;
    justify-content:center;
    z-index:10;
    box-shadow:0 4px 8px rgba(0,0,0,.12);
}

.box.vertical{
    width:34px;
    height:72px;
}

.box.empty{
    background:#d4d9de;
    color:#777;
}

.highlight{
    animation:pulse .8s infinite;
    background:red !important;
    z-index:999;
}

.train-highlight{
    animation:pulseTrain 1s infinite;
    background:#00ff4c !important;
    z-index:999;
}

@keyframes pulse{

    0%{
        transform:scale(1);
    }

    50%{
        transform:scale(1.4);
    }

    100%{
        transform:scale(1);
    }
}

@keyframes pulseTrain{

    0%{
        transform:scale(1);
        box-shadow:0 0 0 0 rgba(0,255,76,.6);
    }

    70%{
        transform:scale(1.1);
        box-shadow:0 0 0 18px rgba(0,255,76,0);
    }

    100%{
        transform:scale(1);
    }
}

.parking-label{
    position:absolute;
    z-index:30;
    font-size:16px;
    font-weight:800;
    color:#136d13;
}

</style>
</head>
<body>

<div class="topbar">

    <div class="search-row">

        <input
            type="text"
            id="searchInput"
            placeholder="Rechercher emballage... ex: 8995"
        >

        <button onclick="searchBox()">
            Localiser
        </button>

    </div>

    <div class="info">
        <div class="badge" id="zoneInfo">Zone : -</div>
        <div class="badge" id="parkingInfo">Parking : -</div>
    </div>

</div>

<div id="viewport">

<div id="gare">

    <div id="zoneD" class="zone">
        <div class="zone-label">D</div>
    </div>

    <div id="zoneC" class="zone">
        <div class="zone-label">C</div>
    </div>

    <div id="zoneB" class="zone">
        <div class="zone-label">B</div>
    </div>

    <div id="zoneA" class="zone">
        <div class="zone-label">A</div>
    </div>

    <div id="bureau" class="fixed">
        Bureau
    </div>

    <div id="bac" class="fixed">
        Bac Marron
    </div>

    <div id="entree" class="marker">
        ⬆ Entrée
    </div>

    <div id="sortie" class="marker">
        ⬇ Sortie
    </div>

    <!-- POSITIONS TRAIN -->

    <div class="train" data-parking="P1" style="top:120px;left:1500px;width:220px;height:40px"></div>
    <div class="parking-label" style="top:90px;left:1590px">P1</div>

    <div class="train" data-parking="P2" style="top:300px;left:1740px;width:40px;height:240px"></div>
    <div class="parking-label" style="top:270px;left:1740px">P2</div>

    <div class="train" data-parking="P3" style="top:760px;left:1500px;width:220px;height:40px"></div>
    <div class="parking-label" style="top:810px;left:1590px">P3</div>

    <div class="train" data-parking="P4" style="top:120px;left:1050px;width:220px;height:40px"></div>
    <div class="parking-label" style="top:90px;left:1140px">P4</div>

    <div class="train" data-parking="P5" style="top:760px;left:1050px;width:220px;height:40px"></div>
    <div class="parking-label" style="top:810px;left:1140px">P5</div>

    <div class="train" data-parking="P6" style="top:120px;left:590px;width:220px;height:40px"></div>
    <div class="parking-label" style="top:90px;left:680px">P6</div>

    <div class="train" data-parking="P7" style="top:650px;left:590px;width:120px;height:40px"></div>
    <div class="parking-label" style="top:700px;left:630px">P7</div>

    <div class="train" data-parking="P8" style="top:300px;left:240px;width:40px;height:240px"></div>
    <div class="parking-label" style="top:270px;left:240px">P8</div>

    <div class="train" data-parking="P9" style="top:120px;left:140px;width:160px;height:40px"></div>
    <div class="parking-label" style="top:90px;left:190px">P9</div>

    <div class="train" data-parking="P10" style="top:700px;left:140px;width:160px;height:40px"></div>
    <div class="parking-label" style="top:750px;left:190px">P10</div>

    <div class="train" data-parking="P11" style="top:450px;left:760px;width:40px;height:180px"></div>
    <div class="parking-label" style="top:420px;left:760px">P11</div>

    <div class="train" data-parking="P12" style="top:450px;left:1500px;width:40px;height:180px"></div>
    <div class="parking-label" style="top:420px;left:1500px">P12</div>


    <?php foreach($emballages as $e): ?>

        <div
            class="box
                <?= $e['orientation'] === 'vertical' ? 'vertical' : '' ?>
                <?= isset($e['empty']) ? 'empty' : '' ?>
            "

            data-ref="<?= $e['ref'] ?>"
            data-zone="<?= $e['zone'] ?>"
            data-parking="<?= $e['parking'] ?>"

            style="
                left:<?= $e['x'] ?>px;
                top:<?= $e['y'] ?>px;
            "
        >
            <?= $e['ref'] ?>
        </div>

    <?php endforeach; ?>

</div>
</div>

<script>

const viewport = document.getElementById('viewport');
const input = document.getElementById('searchInput');

function searchBox(){

    const ref = input.value.trim();

    if(!ref){
        return;
    }

    localiser(ref);
}

function localiser(ref){

    document
        .querySelectorAll('.highlight')
        .forEach(el => el.classList.remove('highlight'));

    document
        .querySelectorAll('.train-highlight')
        .forEach(el => el.classList.remove('train-highlight'));

    const el = document.querySelector(`[data-ref="${ref}"]`);

    if(!el){

        alert('Emballage introuvable');
        return;
    }

    el.classList.add('highlight');

    const zone = el.dataset.zone;
    const parking = el.dataset.parking;

    document.getElementById('zoneInfo').innerHTML = 'Zone : ' + zone;

    document.getElementById('parkingInfo').innerHTML = 'Parking : ' + parking;

    const train = document.querySelector(`[data-parking="${parking}"]`);

    if(train){
        train.classList.add('train-highlight');
    }

    viewport.scrollTo({

        left: el.offsetLeft - (viewport.clientWidth / 2),

        top: el.offsetTop - (viewport.clientHeight / 2),

        behavior:'smooth'
    });

    setTimeout(() => {

        el.classList.remove('highlight');

        if(train){
            train.classList.remove('train-highlight');
        }

    }, 6000);
}

input.addEventListener('keydown', e => {

    if(e.key === 'Enter'){
        searchBox();
    }
});

const params = new URLSearchParams(location.search);
const search = params.get('search');

if(search){

    input.value = search;

    setTimeout(() => {
        localiser(search);
    }, 500);
}

</script>

</body>
</html>
```
