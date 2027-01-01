// Pakistani Jewellery Helper JS
const TOLA_GRAMS = 11.664;

function gramsToTMR(grams) {
    const g = Math.abs(parseFloat(grams) || 0);
    const totalRatti = (g / TOLA_GRAMS) * 96;
    let tola = Math.floor(totalRatti / 96);
    const rem = totalRatti - tola * 96;
    let masha = Math.floor(rem / 8);
    let ratti = Math.round((rem - masha * 8) * 10) / 10;
    if (ratti >= 8) { ratti = 0; masha++; }
    if (masha >= 12) { masha = 0; tola++; }
    return `${tola}T-${masha}M-${ratti.toFixed(1)}R`;
}

function tmrToGrams(tola, masha, ratti) {
    const t = parseFloat(tola) || 0;
    const m = parseFloat(masha) || 0;
    const r = parseFloat(ratti) || 0;
    const totalRatti = (t * 96) + (m * 8) + r;
    return Math.round(((totalRatti / 96) * TOLA_GRAMS) * 10000) / 10000;
}

function autoCalculateKarats(rate24k) {
    const r24 = parseFloat(rate24k) || 0;
    if (r24 <= 0) return;
    const r22 = Math.round(r24 * (22 / 24));
    const r21 = Math.round(r24 * (21 / 24));
    const r18 = Math.round(r24 * (18 / 24));
    const el22 = document.getElementById('rate_22k_tola');
    const el21 = document.getElementById('rate_21k_tola');
    const el18 = document.getElementById('rate_18k_tola');
    if (el22) el22.value = r22;
    if (el21) el21.value = r21;
    if (el18) el18.value = r18;
}
