// sprites.js - Pixel art 2D matrices & Canvas drawing helpers

const PALETTE = {
  ".": null,
  k: "#1a1c2c", // dark outline
  w: "#f4f4f4", // white
  g: "#b0b8c8", // gray
  // Fire
  r: "#d93829", // red
  o: "#ff7f27", // orange
  y: "#ffd84d", // yellow
  f: "#fff2a6", // pale yellow/flame
  // Water
  b: "#2b6cb0", // deep blue
  c: "#4fa8ff", // cyan blue
  l: "#9ad9ff", // light blue
  // Grass
  d: "#1d6e3f", // dark green
  e: "#38b764", // emerald
  m: "#a7f070", // lime
  // Brown / Earth / Pink
  n: "#6e4730", // dark brown
  t: "#a66c41", // tan/brown
  p: "#ff6b9d", // pink
  v: "#a55eea", // purple
};

const SPRITES = {
  // Emberkit (Fire Starter - Base)
  emberkit: [
    "...k..k...k.k...",
    "..kok.ok.koyok..",
    "..koookkkoook...",
    "..koooooooook...",
    "..kowkookowok...",
    "..kooooooooook..",
    "...koorororok...",
    "....kooooook.ko.",
    "...koyyyyookkoyo",
    "..kooyyyyyookkoy",
    "..kooooooook..ko",
    "..kooroorook....",
    "..ko.ko..ko.k...",
    "..kk.kk..kk.kk..",
  ],
  // Blazefox (Fire Starter - Evolved)
  blazefox: [
    "..kk....kk...f..",
    ".krok..kork.fof.",
    ".krookkrookkoyo.",
    ".korrrrrrrokoyo.",
    ".korwkrkwrokoyk.",
    ".krrrrrrrrrokok.",
    "..kryffffyrk.kk.",
    ".koroyyyyyorkok.",
    "koorrrrrrrrokoyo",
    "krorrfffyrrrkoyo",
    "krrrrrrrrrrrkko.",
    ".krrkrrrkrrok...",
    ".krok...krok....",
    ".kkk....kkk.....",
  ],

  // Aquapup (Water Starter - Base)
  aquapup: [
    "...kkk...kkk....",
    "..kccck.kccck...",
    ".kcclcckccclck..",
    ".kcccccccccccck.",
    ".kcwkcckccwccck.",
    ".kcckcccccckcck.",
    "..kclllllllcck..",
    "...kcccccccck...",
    "..kcccllllccck..",
    "..kbbccccccbbk..",
    "..kbccccccccbk..",
    "..kbk.kbbk.kbk..",
    "..kk...kk...kk..",
  ],
  // Tidehound (Water Starter - Evolved)
  tidehound: [
    ".kk..ll..kk..l..",
    "kbbkklkkbbkklbk.",
    "kbcclccclcccbk..",
    "kcccccccccccck..",
    "kcwkcckkccwkck..",
    "kcccclllccccck..",
    ".kbcllwwllcbk...",
    "kbbccccccccbbk..",
    "kbcccllllcccbkl.",
    "kbccccccccccbkl.",
    "kbbbccccccbbbk..",
    ".kbbk.kbbk.kbbk.",
    ".kkk..kkk..kkk..",
  ],

  // Sproutle (Grass Starter - Base)
  sproutle: [
    "......kmk.......",
    ".....kmemk......",
    "......kdk..kk...",
    "...kkkdkkkkeek..",
    "..kmmmeeeememek.",
    ".kmmddddddmmeek.",
    ".kmdmmmmmdmewek.",
    ".kmdmeeedmeeeek.",
    ".kmmddddddmmkk..",
    "..keeeeeeeeek...",
    "..kekk..kkek....",
    "..kk......kk....",
  ],
  // Floratail (Grass Starter - Evolved)
  floratail: [
    "...kpk...kmk....",
    "..kpypk.kmemk...",
    "...kdk..kddk.kpk",
    "..kkddkkdeekkyyk",
    ".kmmmeeeeeemkkpk",
    "kmmddddddmmmmeek",
    "kmdmmmmmdmmewek.",
    "kmdmeeedmeeeeek.",
    "kmmddddddmmmek..",
    ".keeeeeeeeeek...",
    ".keek.keek.keek.",
    ".kkk..kkk..kkk..",
  ],

  // Cindermole (Wild Fire)
  cindermole: [
    ".....koyk.......",
    "....korrok......",
    "...kttttttk.....",
    "..ktntttnttk....",
    "..ktwkttwttk....",
    "..kttpptpttk....",
    "..kttttttttk....",
    "..kntoorotnk....",
    "..knttttttnk....",
    "...kntkktnk.....",
    "...kkk..kkk.....",
  ],

  // Bubblish (Wild Water)
  bubblish: [
    "....l..l........",
    "...lll.ll.......",
    "....kccck...kk..",
    "..kclllllckkcck.",
    ".kcclllwllkclck.",
    ".kccwllkllcccck.",
    ".kcccllllccclck.",
    ".kbbccccccbbbkk.",
    "..kbbbbbbbbk....",
    "...kcckkcck.....",
  ],

  // Mosshroom (Wild Grass)
  mosshroom: [
    "...kkkkkkkk.....",
    "..kmmmmmmmek....",
    ".kmmwmmmmwmmk...",
    "kmeeemmmmmeeek..",
    "keddeeeeeeddek..",
    ".kkkkkkkkkkkk...",
    "...kwwwwwwk.....",
    "...kwkwwkwk.....",
    "...kwwwwwwk.....",
    "...kwwttwwk.....",
    "...kttttttk.....",
    "...kkk..kkk.....",
  ],

  // Capture Orb (for animation)
  orb: [
    "...kkkk...",
    ".kkrrrrkk.",
    ".krrrrrrk.",
    "krrwwwwrrk",
    "kkkwwwwkkk",
    "kwwkwwkwwk",
    "kwwwwwwwwk",
    ".kwwwwwwk.",
    ".kkwwwwkk.",
    "...kkkk...",
  ],
};

export function drawSprite(ctx, id, x, y, scale = 4, options = {}) {
  const matrix = SPRITES[id];
  if (!matrix) return;
  const { flipX = false, flash = false, shadow = true, bobY = 0 } = options;
  const h = matrix.length;
  const w = matrix[0].length;
  const drawW = w * scale;
  const drawH = h * scale;

  if (shadow) {
    ctx.fillStyle = "rgba(0,0,0,0.28)";
    ctx.beginPath();
    ctx.ellipse(x + drawW / 2, y + drawH + 2, drawW * 0.4, scale * 1.1, 0, 0, Math.PI * 2);
    ctx.fill();
  }

  for (let row = 0; row < h; row++) {
    const line = matrix[row];
    for (let col = 0; col < w; col++) {
      const ch = line[col];
      const color = PALETTE[ch];
      if (!color) continue;
      ctx.fillStyle = flash ? "#ffffff" : color;
      const drawCol = flipX ? w - 1 - col : col;
      ctx.fillRect(
        Math.round(x + drawCol * scale),
        Math.round(y + row * scale + bobY),
        scale,
        scale
      );
    }
  }
}

export function drawHomeBackground(ctx, w, h, time) {
  // Sky gradient bands (pixel style)
  ctx.fillStyle = "#62b6ff";
  ctx.fillRect(0, 0, w, 130);
  ctx.fillStyle = "#88cbff";
  ctx.fillRect(0, 75, w, 60);
  ctx.fillStyle = "#b5e0ff";
  ctx.fillRect(0, 115, w, 25);

  // Sun
  ctx.fillStyle = "#ffe066";
  ctx.fillRect(390, 26, 36, 36);
  ctx.fillStyle = "#fff3a3";
  ctx.fillRect(396, 32, 24, 24);

  // Moving clouds
  const cloudX1 = (time * 8) % (w + 100) - 80;
  const cloudX2 = ((time * 5) + 230) % (w + 100) - 80;
  drawCloud(ctx, cloudX1, 34);
  drawCloud(ctx, cloudX2, 62);

  // Distant hills
  ctx.fillStyle = "#4fa866";
  ctx.fillRect(0, 118, w, 28);
  ctx.fillStyle = "#3f9155";
  ctx.beginPath();
  ctx.arc(90, 130, 65, Math.PI, 0);
  ctx.arc(280, 135, 85, Math.PI, 0);
  ctx.arc(430, 130, 60, Math.PI, 0);
  ctx.fill();

  // Main grass meadow
  ctx.fillStyle = "#5cc96f";
  ctx.fillRect(0, 138, w, h - 138);
  ctx.fillStyle = "#4ab55c";
  ctx.fillRect(0, 228, w, h - 228);

  // Fence along the back
  ctx.fillStyle = "#8d5b34";
  ctx.fillRect(0, 130, w, 6);
  ctx.fillRect(0, 142, w, 5);
  for (let fx = 12; fx < w; fx += 40) {
    ctx.fillStyle = "#a66c41";
    ctx.fillRect(fx, 122, 10, 30);
    ctx.fillStyle = "#704523";
    ctx.fillRect(fx + 8, 122, 2, 30);
  }

  // Pixel flowers
  const flowers = [
    [40, 178, "#ffd84d"],
    [115, 240, "#ff6b9d"],
    [340, 190, "#ffffff"],
    [420, 248, "#ffd84d"],
    [250, 260, "#ff6b9d"],
  ];
  for (const [fx, fy, color] of flowers) {
    ctx.fillStyle = "#2d7d46";
    ctx.fillRect(fx + 3, fy + 6, 2, 6);
    ctx.fillStyle = color;
    ctx.fillRect(fx, fy, 8, 6);
    ctx.fillStyle = "#ff9f43";
    ctx.fillRect(fx + 2, fy + 2, 4, 2);
  }

  // Small pixel tree on left
  ctx.fillStyle = "#704523";
  ctx.fillRect(28, 126, 16, 36);
  ctx.fillStyle = "#267a42";
  ctx.fillRect(10, 96, 52, 34);
  ctx.fillStyle = "#38b764";
  ctx.fillRect(16, 86, 40, 30);
  ctx.fillStyle = "#74d47e";
  ctx.fillRect(22, 90, 16, 10);
}

function drawCloud(ctx, x, y) {
  ctx.fillStyle = "#ffffff";
  ctx.fillRect(x, y + 6, 54, 14);
  ctx.fillRect(x + 10, y, 32, 10);
  ctx.fillStyle = "#dcefff";
  ctx.fillRect(x + 2, y + 18, 50, 4);
}

export function drawBattleBackground(ctx, w, h) {
  // Sunset/battle arena sky
  ctx.fillStyle = "#3a4f7a";
  ctx.fillRect(0, 0, w, 120);
  ctx.fillStyle = "#5c76a8";
  ctx.fillRect(0, 70, w, 60);
  ctx.fillStyle = "#8aa5d6";
  ctx.fillRect(0, 110, w, 30);

  // Ground
  ctx.fillStyle = "#59b86c";
  ctx.fillRect(0, 130, w, h - 130);
  ctx.fillStyle = "#489c59";
  ctx.fillRect(0, 210, w, h - 210);

  // Platforms
  ctx.fillStyle = "#3b8049";
  ctx.beginPath();
  ctx.ellipse(345, 142, 82, 22, 0, 0, Math.PI * 2);
  ctx.fill();
  ctx.fillStyle = "#6dd680";
  ctx.beginPath();
  ctx.ellipse(345, 136, 74, 18, 0, 0, Math.PI * 2);
  ctx.fill();

  ctx.fillStyle = "#3b8049";
  ctx.beginPath();
  ctx.ellipse(125, 228, 92, 24, 0, 0, Math.PI * 2);
  ctx.fill();
  ctx.fillStyle = "#6dd680";
  ctx.beginPath();
  ctx.ellipse(125, 222, 84, 20, 0, 0, Math.PI * 2);
  ctx.fill();
}
