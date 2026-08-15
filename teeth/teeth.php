<?php
// you can also handle POST here later if needed
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dental Chart</title>

<style>
body {
    background:#0d1117;
    color:#fff;
    font-family:Arial;
}

/* tooth styles */
.tooth {
    fill:#e6edf3;
    stroke:#333;
    cursor:pointer;
    transition:.2s;
}

.tooth:hover {
    fill:#58a6ff;
}

.tooth.selected {
    fill:#f2cc60;
}

/* tooltip */
#tooltip {
    position:absolute;
    background:#111;
    padding:6px 10px;
    border-radius:6px;
    font-size:12px;
    pointer-events:none;
    opacity:0;
    transition:.2s;
}

/* info box */
#infoBox {
    margin-top:15px;
    padding:10px;
    background:#161b22;
    border-radius:8px;
    width:300px;
}
</style>
</head>

<body>

<h2>Dental Chart</h2>

<div id="tooltip"></div>

<!-- SVG -->
<svg viewBox="20 15 250 200" width="400">

    <path id="tooth-11" class="tooth" d="M113 30 L120 40 L110 40 Z"/>
    <path id="tooth-12" class="tooth" d="M95 35 L100 45 L90 45 Z"/>
    <path id="tooth-13" class="tooth" d="M80 50 L85 60 L75 60 Z"/>
    <path id="tooth-14" class="tooth" d="M65 65 L70 75 L60 75 Z"/>
    <path id="tooth-15" class="tooth" d="M55 80 L60 90 L50 90 Z"/>

</svg>

<div id="infoBox">
    👉 Hover a tooth to see info  
</div>

<script>
// tooth types
const types = {
    1: "Central Incisor",
    2: "Lateral Incisor",
    3: "Canine",
    4: "Premolar",
    5: "Premolar",
    6: "Molar",
    7: "Molar",
    8: "Wisdom Tooth"
};

const tooltip = document.getElementById("tooltip");
const infoBox = document.getElementById("infoBox");

document.querySelectorAll(".tooth").forEach(tooth => {

    tooth.addEventListener("mouseenter", (e) => {
        let id = tooth.id.split("-")[1];
        let type = types[id[1]];

        tooltip.innerHTML = "Tooth " + id + "<br>" + type;
        tooltip.style.opacity = 1;
    });

    tooth.addEventListener("mousemove", (e) => {
        tooltip.style.left = e.pageX + 10 + "px";
        tooltip.style.top = e.pageY + 10 + "px";
    });

    tooth.addEventListener("mouseleave", () => {
        tooltip.style.opacity = 0;
    });

    tooth.addEventListener("click", () => {
        tooth.classList.toggle("selected");

        let id = tooth.id.split("-")[1];
        let type = types[id[1]];

        infoBox.innerHTML = `
            <b>Selected Tooth:</b> ${id} <br>
            <b>Type:</b> ${type}
        `;
    });

});
</script>

</body>
</html>