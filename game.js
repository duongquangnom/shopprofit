// game.js - YakkaMon Game Loop, State Machine, Battle, Care & Web Audio SFX
import { SPECIES, STARTER_IDS, WILD_IDS, ITEMS, TYPE_CHART, createCreature } from "./data.js";
import { drawSprite, drawHomeBackground, drawBattleBackground } from "./sprites.js";

const SAVE_KEY = "yakkamon_save_v1";

// --- DOM Elements ---
const canvas = document.getElementById("game-canvas");
const ctx = canvas.getContext("2d");
ctx.imageSmoothingEnabled = false;

const coinDisplay = document.getElementById("coin-display");
const btnMute = document.getElementById("btn-mute");
const btnReset = document.getElementById("btn-reset");
const messageBox = document.getElementById("message-box");
const statusPanel = document.getElementById("status-panel");
const controlsPanel = document.getElementById("controls-panel");

const petNameEl = document.getElementById("pet-name");
const petTypeEl = document.getElementById("pet-type");
const petLevelEl = document.getElementById("pet-level");
const barHp = document.getElementById("bar-hp");
const valHp = document.getElementById("val-hp");
const barHunger = document.getElementById("bar-hunger");
const valHunger = document.getElementById("val-hunger");
const barMood = document.getElementById("bar-mood");
const valMood = document.getElementById("val-mood");
const barEnergy = document.getElementById("bar-energy");
const valEnergy = document.getElementById("val-energy");
const barExp = document.getElementById("bar-exp");
const valExp = document.getElementById("val-exp");

const overlayModal = document.getElementById("overlay-modal");
const modalTitle = document.getElementById("modal-title");
const modalBody = document.getElementById("modal-body");
const btnCloseModal = document.getElementById("btn-close-modal");

// --- Web Audio API 8-bit Synthesizer ---
let audioCtx = null;
let sfxEnabled = true;

function ensureAudio() {
  if (!audioCtx) {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (AudioCtx) audioCtx = new AudioCtx();
  }
  if (audioCtx && audioCtx.state === "suspended") {
    audioCtx.resume().catch(() => {});
  }
}

function playTone(freq, duration = 0.08, type = "square", volume = 0.06, slideTo = null) {
  if (!sfxEnabled) return;
  ensureAudio();
  if (!audioCtx) return;

  const osc = audioCtx.createOscillator();
  const gain = audioCtx.createGain();
  osc.type = type;
  const now = audioCtx.currentTime;
  osc.frequency.setValueAtTime(freq, now);
  if (slideTo) {
    osc.frequency.linearRampToValueAtTime(slideTo, now + duration);
  }
  gain.gain.setValueAtTime(volume, now);
  gain.gain.exponentialRampToValueAtTime(0.001, now + duration);

  osc.connect(gain);
  gain.connect(audioCtx.destination);
  osc.start(now);
  osc.stop(now + duration);
}

function playSfx(name) {
  if (!sfxEnabled) return;
  switch (name) {
    case "click":
      playTone(520, 0.05, "square", 0.04, 680);
      break;
    case "hit":
      playTone(190, 0.12, "sawtooth", 0.07, 80);
      break;
    case "super":
      playTone(280, 0.08, "square", 0.07, 420);
      setTimeout(() => playTone(160, 0.14, "sawtooth", 0.08, 70), 60);
      break;
    case "heal":
      playTone(440, 0.09, "triangle", 0.06);
      setTimeout(() => playTone(554, 0.09, "triangle", 0.06), 80);
      setTimeout(() => playTone(659, 0.14, "triangle", 0.06), 160);
      break;
    case "levelup":
      [523, 659, 784, 1046].forEach((f, i) => {
        setTimeout(() => playTone(f, 0.11, "square", 0.06), i * 85);
      });
      break;
    case "catch":
      [392, 523, 659, 784, 1046].forEach((f, i) => {
        setTimeout(() => playTone(f, 0.1, "triangle", 0.07), i * 75);
      });
      break;
    case "fail":
      playTone(260, 0.15, "sawtooth", 0.06, 130);
      break;
    case "run":
      playTone(380, 0.08, "square", 0.05, 220);
      setTimeout(() => playTone(280, 0.1, "square", 0.05, 160), 70);
      break;
  }
}

// --- Game State ---
let state = {
  screen: "starter", // "starter" | "home" | "battle"
  coins: 80,
  party: [],
  activeIndex: 0,
  inventory: {
    berry: 3,
    potion: 2,
    orb: 3,
    treat: 1,
    super_potion: 0,
  },
};

let battle = null; // { enemy, busy, turn, orbAnim }
let homePet = { x: 205, y: 175, vx: 28, dir: 1, pauseTimer: 0 };
let floatingTexts = []; // { text, x, y, color, life, maxLife }
let shakeTimer = 0;
let flashPlayer = 0;
let flashEnemy = 0;
let messageTimer = null;
let lastTime = 0;
let elapsedTime = 0;

function getActivePet() {
  return state.party[state.activeIndex] || state.party[0] || null;
}

// --- Save / Load ---
function saveGame() {
  try {
    const payload = {
      coins: state.coins,
      party: state.party,
      activeIndex: state.activeIndex,
      inventory: state.inventory,
    };
    localStorage.setItem(SAVE_KEY, JSON.stringify(payload));
  } catch (e) {
    console.warn("Could not save game:", e);
  }
}

function loadGame() {
  try {
    const raw = localStorage.getItem(SAVE_KEY);
    if (!raw) return false;
    const data = JSON.parse(raw);
    if (!data.party || !data.party.length) return false;
    state.coins = typeof data.coins === "number" ? data.coins : 80;
    state.party = data.party;
    state.activeIndex = Math.min(data.activeIndex || 0, state.party.length - 1);
    state.inventory = { berry: 0, potion: 0, orb: 0, treat: 0, super_potion: 0, ...data.inventory };
    return true;
  } catch {
    return false;
  }
}

function resetGame() {
  if (!confirm("Bạn có chắc muốn xóa toàn bộ dữ liệu lưu và chơi lại từ đầu?")) return;
  playSfx("click");
  localStorage.removeItem(SAVE_KEY);
  state = {
    screen: "starter",
    coins: 80,
    party: [],
    activeIndex: 0,
    inventory: { berry: 3, potion: 2, orb: 3, treat: 1, super_potion: 0 },
  };
  battle = null;
  floatingTexts = [];
  closeModal();
  renderUI();
  showMessage("Chọn một thú khởi đầu mới nhé!");
}

// --- UI Helpers ---
function showMessage(text, duration = 2800) {
  messageBox.textContent = text;
  messageBox.classList.remove("hidden");
  if (messageTimer) clearTimeout(messageTimer);
  if (duration > 0) {
    messageTimer = setTimeout(() => {
      messageBox.classList.add("hidden");
    }, duration);
  }
}

function spawnFloatText(text, x, y, color = "#ffffff") {
  floatingTexts.push({ text, x, y, color, life: 1.0, maxLife: 1.0 });
}

function updateTopBar() {
  coinDisplay.textContent = `GOLD: ${state.coins}`;
  btnMute.textContent = sfxEnabled ? "SFX: ON" : "SFX: OFF";
}

function updateStatusPanel() {
  const pet = getActivePet();
  if (!pet || state.screen === "starter") {
    statusPanel.classList.add("hidden");
    return;
  }
  statusPanel.classList.remove("hidden");
  petNameEl.textContent = pet.name;
  petTypeEl.textContent = TYPE_CHART[pet.type].label;
  petTypeEl.className = `type-badge ${pet.type}`;
  petLevelEl.textContent = `LV.${pet.level}`;

  const hpPct = Math.max(0, Math.min(100, (pet.hp / pet.maxHp) * 100));
  barHp.style.width = `${hpPct}%`;
  barHp.style.background = hpPct < 30 ? "var(--hp-low)" : "var(--hp)";
  valHp.textContent = `${pet.hp}/${pet.maxHp}`;

  barHunger.style.width = `${Math.max(0, Math.min(100, pet.hunger))}%`;
  valHunger.textContent = `${Math.round(pet.hunger)}%`;

  barMood.style.width = `${Math.max(0, Math.min(100, pet.mood))}%`;
  valMood.textContent = `${Math.round(pet.mood)}%`;

  barEnergy.style.width = `${Math.max(0, Math.min(100, pet.energy))}%`;
  valEnergy.textContent = `${Math.round(pet.energy)}%`;

  barExp.style.width = `${Math.max(0, Math.min(100, (pet.exp / pet.expToNext) * 100))}%`;
  valExp.textContent = `${pet.exp}/${pet.expToNext}`;
}

function renderUI() {
  updateTopBar();
  updateStatusPanel();
  controlsPanel.innerHTML = "";

  if (state.screen === "starter") {
    const title = document.createElement("div");
    title.style.fontSize = "9px";
    title.style.textAlign = "center";
    title.style.color = "#ffcc33";
    title.textContent = "CHỌN THÚ KHỞI ĐẦU";
    controlsPanel.appendChild(title);

    const grid = document.createElement("div");
    grid.className = "btn-grid cols-3";
    STARTER_IDS.forEach((id) => {
      const sp = SPECIES[id];
      const btn = document.createElement("button");
      btn.className = "action-btn";
      btn.style.borderColor = TYPE_CHART[sp.type].color;
      btn.innerHTML = `${sp.name}<br><small style="color:${TYPE_CHART[sp.type].color}">${TYPE_CHART[sp.type].label}</small>`;
      btn.onclick = () => chooseStarter(id);
      grid.appendChild(btn);
    });
    controlsPanel.appendChild(grid);
    return;
  }

  if (state.screen === "home") {
    const row1 = document.createElement("div");
    row1.className = "btn-grid cols-3";
    row1.innerHTML = `
      <button class="action-btn" id="btn-feed">CHO ĂN</button>
      <button class="action-btn" id="btn-play">CHƠI ĐÙA</button>
      <button class="action-btn" id="btn-rest">NGHỈ NGƠI</button>
    `;
    controlsPanel.appendChild(row1);

    const row2 = document.createElement("div");
    row2.className = "btn-grid cols-4";
    row2.innerHTML = `
      <button class="action-btn primary" id="btn-explore">CHIẾN ĐẤU</button>
      <button class="action-btn info" id="btn-bag">TÚI ĐỒ</button>
      <button class="action-btn accent" id="btn-party">ĐỘI HÌNH</button>
      <button class="action-btn gold" id="btn-shop">CỬA HÀNG</button>
    `;
    controlsPanel.appendChild(row2);

    document.getElementById("btn-feed").onclick = actionFeed;
    document.getElementById("btn-play").onclick = actionPlay;
    document.getElementById("btn-rest").onclick = actionRest;
    document.getElementById("btn-explore").onclick = startBattle;
    document.getElementById("btn-bag").onclick = () => openBagModal(false);
    document.getElementById("btn-party").onclick = openPartyModal;
    document.getElementById("btn-shop").onclick = openShopModal;
    return;
  }

  if (state.screen === "battle" && battle) {
    const pet = getActivePet();
    const sp = SPECIES[pet.speciesId];
    const grid = document.createElement("div");
    grid.className = "btn-grid";

    const btnAtk = document.createElement("button");
    btnAtk.className = "action-btn primary";
    btnAtk.textContent = "TẤN CÔNG";
    btnAtk.disabled = battle.busy;
    btnAtk.onclick = () => playerAttack(false);

    const btnSkill = document.createElement("button");
    btnSkill.className = "action-btn info";
    btnSkill.innerHTML = `${sp.skill.name}<br><small>(${sp.skill.energyCost} NL)</small>`;
    btnSkill.disabled = battle.busy || pet.energy < sp.skill.energyCost;
    btnSkill.onclick = () => playerAttack(true);

    const btnItem = document.createElement("button");
    btnItem.className = "action-btn accent";
    btnItem.textContent = "VẬT PHẨM";
    btnItem.disabled = battle.busy;
    btnItem.onclick = () => openBagModal(true);

    const btnRun = document.createElement("button");
    btnRun.className = "action-btn";
    btnRun.textContent = "CHẠY TRỐN";
    btnRun.disabled = battle.busy;
    btnRun.onclick = actionRun;

    grid.append(btnAtk, btnSkill, btnItem, btnRun);
    controlsPanel.appendChild(grid);
  }
}

// --- Starter Selection ---
function chooseStarter(speciesId) {
  playSfx("levelup");
  const starter = createCreature(speciesId, 1);
  state.party = [starter];
  state.activeIndex = 0;
  state.screen = "home";
  saveGame();
  renderUI();
  showMessage(`Chào mừng ${starter.name} về trang trại!`);
}

// --- Home Care Actions ---
function actionFeed() {
  const pet = getActivePet();
  if (state.inventory.berry > 0) {
    state.inventory.berry--;
    pet.hunger = Math.min(100, pet.hunger + 35);
    pet.hp = Math.min(pet.maxHp, pet.hp + 20);
    pet.mood = Math.min(100, pet.mood + 10);
    playSfx("heal");
    spawnFloatText("+HP +ĐÓI", homePet.x + 12, homePet.y - 8, "#4ee44e");
    showMessage(`Cho ${pet.name} ăn Berry! (+20 HP, +35 Đói)`);
  } else {
    pet.hunger = Math.min(100, pet.hunger + 15);
    playSfx("click");
    spawnFloatText("+15 ĐÓI", homePet.x + 12, homePet.y - 8, "#ff9f43");
    showMessage(`Hết Berry! Cho ăn cỏ dại (+15 Đói).`);
  }
  saveGame();
  renderUI();
}

function actionPlay() {
  const pet = getActivePet();
  if (pet.energy < 15) {
    playSfx("fail");
    showMessage(`${pet.name} đang mệt! Hãy cho nghỉ ngơi.`);
    return;
  }
  pet.mood = Math.min(100, pet.mood + 28);
  pet.energy = Math.max(0, pet.energy - 15);
  pet.hunger = Math.max(0, pet.hunger - 8);
  playSfx("heal");
  spawnFloatText("♥ VUI!", homePet.x + 16, homePet.y - 10, "#ff6b9d");
  showMessage(`${pet.name} rất vui khi chơi cùng bạn!`);
  saveGame();
  renderUI();
}

function actionRest() {
  const pet = getActivePet();
  pet.hp = Math.min(pet.maxHp, pet.hp + Math.ceil(pet.maxHp * 0.45));
  pet.energy = Math.min(100, pet.energy + 45);
  playSfx("heal");
  spawnFloatText("+HP +NL", homePet.x + 12, homePet.y - 8, "#54a0ff");
  showMessage(`${pet.name} nghỉ ngơi và hồi phục sức lực!`);
  saveGame();
  renderUI();
}

// --- Battle System ---
function getTypeMultiplier(atkType, defType) {
  if (TYPE_CHART[atkType].strong === defType) return 1.5;
  if (TYPE_CHART[atkType].weak === defType) return 0.7;
  return 1.0;
}

function startBattle() {
  const pet = getActivePet();
  if (pet.hp <= 0) {
    playSfx("fail");
    showMessage(`${pet.name} đã kiệt sức! Hãy hồi máu trước.`);
    return;
  }
  playSfx("click");
  const wildId = WILD_IDS[Math.floor(Math.random() * WILD_IDS.length)];
  const enemyLevel = Math.max(1, pet.level + Math.floor(Math.random() * 2) - 1);
  const enemy = createCreature(wildId, enemyLevel);

  battle = {
    enemy,
    busy: false,
    orbAnim: 0,
  };
  state.screen = "battle";
  renderUI();
  showMessage(`${enemy.name} hoang dã (LV.${enemy.level}) xuất hiện!`, 0);
}

function calcDamage(attacker, defender, power = 1.0, moveType = attacker.type) {
  const mult = getTypeMultiplier(moveType, defender.type);
  const raw = (attacker.atk * power - defender.def * 0.45) * mult;
  const variance = 0.9 + Math.random() * 0.2;
  const dmg = Math.max(4, Math.round(raw * variance));
  return { dmg, mult };
}

function playerAttack(useSkill) {
  if (!battle || battle.busy) return;
  const pet = getActivePet();
  const sp = SPECIES[pet.speciesId];
  const power = useSkill ? sp.skill.power : 1.0;
  const label = useSkill ? sp.skill.name : "Tấn công";

  if (useSkill) {
    if (pet.energy < sp.skill.energyCost) {
      playSfx("fail");
      showMessage("Không đủ năng lượng!", 1500);
      return;
    }
    pet.energy = Math.max(0, pet.energy - sp.skill.energyCost);
  }

  battle.busy = true;
  renderUI();

  const { dmg, mult } = calcDamage(pet, battle.enemy, power, pet.type);
  battle.enemy.hp = Math.max(0, battle.enemy.hp - dmg);
  flashEnemy = 0.22;
  shakeTimer = mult > 1 ? 0.24 : 0.14;
  playSfx(mult > 1 ? "super" : "hit");
  spawnFloatText(
    mult > 1 ? `-${dmg}!` : `-${dmg}`,
    340,
    92,
    mult > 1 ? "#ffd84d" : "#ff6b6b"
  );

  let note = `${pet.name} dùng ${label}: -${dmg} HP`;
  if (mult > 1) note += " (KHẮC HỆ!)";
  if (mult < 1) note += " (Kém hiệu quả)";
  showMessage(note, 0);

  setTimeout(() => {
    if (!battle) return;
    if (battle.enemy.hp <= 0) {
      handleVictory();
    } else {
      enemyTurn();
    }
  }, 850);
}

function enemyTurn() {
  if (!battle) return;
  const pet = getActivePet();
  const e = battle.enemy;
  const useSkill = Math.random() < 0.35;
  const eSp = SPECIES[e.speciesId];
  const power = useSkill ? eSp.skill.power : 1.0;
  const { dmg, mult } = calcDamage(e, pet, power, e.type);

  pet.hp = Math.max(0, pet.hp - dmg);
  flashPlayer = 0.22;
  shakeTimer = 0.16;
  playSfx(mult > 1 ? "super" : "hit");
  spawnFloatText(`-${dmg}`, 125, 165, "#ff5e57");
  updateStatusPanel();

  showMessage(
    `${e.name} dùng ${useSkill ? eSp.skill.name : "Tấn công"}: -${dmg} HP`,
    0
  );

  setTimeout(() => {
    if (!battle) return;
    if (pet.hp <= 0) {
      pet.hp = 0;
      playSfx("fail");
      showMessage(`${pet.name} đã ngất xỉu! Quay về trang trại...`, 2600);
      state.screen = "home";
      battle = null;
      saveGame();
      renderUI();
    } else {
      battle.busy = false;
      renderUI();
    }
  }, 850);
}

function tryCapture() {
  if (!battle || battle.busy) return;
  if (state.inventory.orb <= 0) {
    playSfx("fail");
    showMessage("Bạn đã hết Capture Orb!");
    return;
  }
  state.inventory.orb--;
  battle.busy = true;
  battle.orbAnim = 0.9;
  renderUI();
  playSfx("click");
  showMessage("Đang ném Capture Orb...", 0);

  const e = battle.enemy;
  const hpRatio = e.hp / e.maxHp;
  // Máu càng thấp, tỉ lệ bắt càng cao (35% đến 92%)
  const catchChance = Math.min(0.92, 0.35 + (1 - hpRatio) * 0.6);

  setTimeout(() => {
    if (!battle) return;
    if (Math.random() <= catchChance) {
      playSfx("catch");
      const caught = { ...e, uid: `${e.speciesId}_${Date.now()}` };
      state.party.push(caught);
      spawnFloatText("ĐÃ BẮT!", 335, 86, "#4ee44e");
      showMessage(`Thành công! Đã thu phục ${caught.name}!`, 2600);
      saveGame();
      setTimeout(() => {
        state.screen = "home";
        battle = null;
        renderUI();
      }, 1200);
    } else {
      playSfx("fail");
      spawnFloatText("TRƯỢT!", 335, 86, "#ffcc33");
      showMessage(`${e.name} đã thoát khỏi Orb!`, 0);
      setTimeout(enemyTurn, 750);
    }
  }, 950);
}

function actionRun() {
  if (!battle || battle.busy) return;
  playSfx("run");
  showMessage("Bạn đã chạy trốn an toàn!");
  state.screen = "home";
  battle = null;
  saveGame();
  renderUI();
}

function handleVictory() {
  const pet = getActivePet();
  const e = battle.enemy;
  const expGain = 28 + e.level * 12;
  const coinGain = 20 + e.level * 10;

  pet.exp += expGain;
  pet.hunger = Math.max(0, pet.hunger - 10);
  state.coins += coinGain;

  let msg = `Thắng! +${expGain} EXP, +${coinGain} GOLD`;
  playSfx("levelup");

  // Level Up loop
  while (pet.exp >= pet.expToNext) {
    pet.exp -= pet.expToNext;
    pet.level++;
    pet.expToNext = 45 + (pet.level - 1) * 25;
    pet.maxHp += 8;
    pet.hp = pet.maxHp;
    pet.atk += 3;
    pet.def += 2;
    msg += ` | LÊN LV.${pet.level}!`;

    // Check Evolution at Level 5
    const sp = SPECIES[pet.speciesId];
    if (sp.evolveAt && pet.level >= sp.evolveAt && sp.evolveTo) {
      const nextSp = SPECIES[sp.evolveTo];
      pet.speciesId = nextSp.id;
      pet.name = nextSp.name;
      pet.maxHp += 20;
      pet.hp = pet.maxHp;
      pet.atk += 7;
      pet.def += 5;
      msg += ` | TIẾN HÓA THÀNH ${nextSp.name.toUpperCase()}!`;
      spawnFloatText("EVOLVE!", 115, 145, "#ffd84d");
    }
  }

  saveGame();
  showMessage(msg, 3400);
  setTimeout(() => {
    state.screen = "home";
    battle = null;
    renderUI();
  }, 1500);
}

// --- Modals (Bag / Party / Shop) ---
function openModal(title) {
  modalTitle.textContent = title;
  modalBody.innerHTML = "";
  overlayModal.classList.remove("hidden");
}

function closeModal() {
  overlayModal.classList.add("hidden");
}

function openBagModal(inBattle) {
  playSfx("click");
  openModal(inBattle ? "VẬT PHẨM TRẬN ĐẤU" : "TÚI ĐỒ");
  const ids = Object.keys(ITEMS);
  let count = 0;

  ids.forEach((id) => {
    const qty = state.inventory[id] || 0;
    const item = ITEMS[id];
    if (qty <= 0) return;
    if (inBattle && !item.usableBattle) return;
    count++;

    const row = document.createElement("div");
    row.className = "list-row";
    row.innerHTML = `
      <div class="list-info">
        <div class="list-title">${item.name} x${qty}</div>
        <div class="list-sub">${item.desc}</div>
      </div>
    `;
    const btn = document.createElement("button");
    btn.className = "mini-btn";
    btn.textContent = "DÙNG";
    btn.onclick = () => useItem(id, inBattle);
    row.appendChild(btn);
    modalBody.appendChild(row);
  });

  if (count === 0) {
    modalBody.innerHTML = `<div class="list-row"><div class="list-info">Không có vật phẩm phù hợp.</div></div>`;
  }
}

function useItem(itemId, inBattle) {
  const item = ITEMS[itemId];
  if (!item || (state.inventory[itemId] || 0) <= 0) return;

  if (item.effect.capture) {
    if (!inBattle) return;
    closeModal();
    tryCapture();
    return;
  }

  state.inventory[itemId]--;
  const pet = getActivePet();
  if (item.effect.hp) pet.hp = Math.min(pet.maxHp, pet.hp + item.effect.hp);
  if (item.effect.hunger) pet.hunger = Math.min(100, pet.hunger + item.effect.hunger);
  if (item.effect.mood) pet.mood = Math.min(100, pet.mood + item.effect.mood);
  if (item.effect.energy) pet.energy = Math.min(100, pet.energy + item.effect.energy);

  playSfx("heal");
  saveGame();
  closeModal();
  renderUI();
  showMessage(`Đã dùng ${item.name} cho ${pet.name}!`);

  if (inBattle && battle) {
    battle.busy = true;
    renderUI();
    setTimeout(enemyTurn, 750);
  }
}

function openPartyModal() {
  playSfx("click");
  openModal(`ĐỘI HÌNH (${state.party.length})`);

  state.party.forEach((p, idx) => {
    const row = document.createElement("div");
    row.className = `list-row ${idx === state.activeIndex ? "active" : ""}`;
    row.innerHTML = `
      <div class="list-info">
        <div class="list-title">${p.name} <span class="type-badge ${p.type}">${TYPE_CHART[p.type].label}</span> LV.${p.level}</div>
        <div class="list-sub">HP ${p.hp}/${p.maxHp} | ATK ${p.atk} | DEF ${p.def}</div>
      </div>
    `;
    const btn = document.createElement("button");
    btn.className = "mini-btn";
    btn.textContent = idx === state.activeIndex ? "ĐANG CHỌN" : "CHỌN";
    btn.disabled = idx === state.activeIndex;
    btn.onclick = () => {
      state.activeIndex = idx;
      playSfx("click");
      saveGame();
      closeModal();
      renderUI();
      showMessage(`Đã chọn ${p.name}!`);
    };
    row.appendChild(btn);
    modalBody.appendChild(row);
  });
}

function openShopModal() {
  playSfx("click");
  openModal(`CỬA HÀNG (${state.coins}G)`);

  Object.values(ITEMS).forEach((item) => {
    const row = document.createElement("div");
    row.className = "list-row";
    row.innerHTML = `
      <div class="list-info">
        <div class="list-title">${item.name} - ${item.price}G</div>
        <div class="list-sub">${item.desc} (Đang có: ${state.inventory[item.id] || 0})</div>
      </div>
    `;
    const btn = document.createElement("button");
    btn.className = "mini-btn";
    btn.textContent = "MUA";
    btn.disabled = state.coins < item.price;
    btn.onclick = () => {
      if (state.coins < item.price) return;
      state.coins -= item.price;
      state.inventory[item.id] = (state.inventory[item.id] || 0) + 1;
      playSfx("heal");
      saveGame();
      updateTopBar();
      openShopModal();
    };
    row.appendChild(btn);
    modalBody.appendChild(row);
  });
}

// --- Rendering & Game Loop ---
function update(dt) {
  elapsedTime += dt;
  if (shakeTimer > 0) shakeTimer = Math.max(0, shakeTimer - dt);
  if (flashPlayer > 0) flashPlayer = Math.max(0, flashPlayer - dt);
  if (flashEnemy > 0) flashEnemy = Math.max(0, flashEnemy - dt);

  if (state.screen === "home") {
    if (homePet.pauseTimer > 0) {
      homePet.pauseTimer -= dt;
    } else {
      homePet.x += homePet.vx * homePet.dir * dt;
      if (homePet.x < 70) {
        homePet.x = 70;
        homePet.dir = 1;
        homePet.pauseTimer = 0.8 + Math.random();
      } else if (homePet.x > 345) {
        homePet.x = 345;
        homePet.dir = -1;
        homePet.pauseTimer = 0.8 + Math.random();
      } else if (Math.random() < dt * 0.18) {
        homePet.pauseTimer = 0.6 + Math.random() * 1.2;
      }
    }
  }

  if (battle && battle.orbAnim > 0) {
    battle.orbAnim = Math.max(0, battle.orbAnim - dt);
  }

  for (let i = floatingTexts.length - 1; i >= 0; i--) {
    const ft = floatingTexts[i];
    ft.life -= dt;
    ft.y -= 28 * dt;
    if (ft.life <= 0) floatingTexts.splice(i, 1);
  }
}

function draw() {
  const w = canvas.width;
  const h = canvas.height;
  ctx.save();

  if (shakeTimer > 0) {
    const sx = (Math.random() - 0.5) * 10;
    const sy = (Math.random() - 0.5) * 6;
    ctx.translate(sx, sy);
  }

  if (state.screen === "starter") {
    drawHomeBackground(ctx, w, h, elapsedTime);
    const xs = [95, 210, 325];
    STARTER_IDS.forEach((id, i) => {
      const bob = Math.sin(elapsedTime * 3 + i) * 3;
      drawSprite(ctx, id, xs[i], 160, 4, { bobY: bob });
    });
  } else if (state.screen === "home") {
    drawHomeBackground(ctx, w, h, elapsedTime);
    const pet = getActivePet();
    if (pet) {
      const isMoving = homePet.pauseTimer <= 0;
      const bob = isMoving ? Math.abs(Math.sin(elapsedTime * 9)) * -6 : Math.sin(elapsedTime * 3) * 2;
      drawSprite(ctx, pet.speciesId, homePet.x, homePet.y, 4, {
        flipX: homePet.dir > 0,
        bobY: bob,
      });
    }
  } else if (state.screen === "battle" && battle) {
    drawBattleBackground(ctx, w, h);
    const pet = getActivePet();
    const e = battle.enemy;

    // Enemy sprite
    const eBob = Math.sin(elapsedTime * 3.5) * 2.5;
    drawSprite(ctx, e.speciesId, 312, 74, 4, {
      flash: flashEnemy > 0,
      bobY: eBob,
    });

    // Enemy HUD box on canvas
    ctx.fillStyle = "rgba(24,28,46,0.9)";
    ctx.fillRect(16, 18, 195, 50);
    ctx.strokeStyle = "#ffffff";
    ctx.lineWidth = 2;
    ctx.strokeRect(16, 18, 195, 50);
    ctx.fillStyle = "#fff";
    ctx.font = '10px "Press Start 2P", monospace';
    ctx.fillText(`${e.name} LV.${e.level}`, 26, 36);
    ctx.fillStyle = "#0d101c";
    ctx.fillRect(26, 46, 168, 12);
    const ePct = Math.max(0, e.hp / e.maxHp);
    ctx.fillStyle = ePct < 0.3 ? "#ff4d4d" : "#4ee44e";
    ctx.fillRect(26, 46, Math.round(168 * ePct), 12);

    // Player sprite
    const pBob = Math.sin(elapsedTime * 3 + 1) * 2;
    drawSprite(ctx, pet.speciesId, 92, 152, 4, {
      flipX: true,
      flash: flashPlayer > 0,
      bobY: pBob,
    });

    // Capture orb throw animation
    if (battle.orbAnim > 0) {
      const progress = 1 - battle.orbAnim / 0.9;
      const ox = 150 + (335 - 150) * progress;
      const oy = 180 + (100 - 180) * progress - Math.sin(progress * Math.PI) * 70;
      drawSprite(ctx, "orb", ox, oy, 3, { shadow: false });
    }
  }

  // Floating texts
  ctx.font = '11px "Press Start 2P", monospace';
  floatingTexts.forEach((ft) => {
    ctx.globalAlpha = Math.max(0, ft.life / ft.maxLife);
    ctx.fillStyle = "#111";
    ctx.fillText(ft.text, ft.x + 2, ft.y + 2);
    ctx.fillStyle = ft.color;
    ctx.fillText(ft.text, ft.x, ft.y);
  });
  ctx.globalAlpha = 1;

  ctx.restore();
}

function loop(timestamp) {
  const dt = Math.min(0.05, (timestamp - lastTime) / 1000 || 0);
  lastTime = timestamp;
  update(dt);
  draw();
  requestAnimationFrame(loop);
}

// --- Event Wiring ---
btnMute.onclick = () => {
  sfxEnabled = !sfxEnabled;
  updateTopBar();
  if (sfxEnabled) playSfx("click");
};

btnReset.onclick = resetGame;
btnCloseModal.onclick = closeModal;
overlayModal.onclick = (e) => {
  if (e.target === overlayModal) closeModal();
};

// --- Init ---
if (loadGame()) {
  state.screen = "home";
  showMessage(`Chào mừng trở lại! ${getActivePet().name} đang chờ bạn.`);
} else {
  state.screen = "starter";
  showMessage("Chọn một trong 3 thú khởi đầu để bắt đầu!", 0);
}
renderUI();
requestAnimationFrame(loop);
