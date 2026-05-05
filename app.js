const KEY = 'timetable';
let data = JSON.parse(localStorage.getItem(KEY) || '[]');
let editId = null;

const form = document.getElementById('entryForm');
const rows = document.getElementById('rows');
const submitBtn = document.getElementById('submitBtn');
const totalStat = document.querySelector('[data-total]');
const daysStat = document.querySelector('[data-days]');
const nextStat = document.querySelector('[data-next]');
const fields = ['course', 'day', 'start', 'end', 'room'];
const dayOrder = { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6 };

function save() {
  localStorage.setItem(KEY, JSON.stringify(data));
}

function esc(value) {
  return String(value).replace(/[&<>"']/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[character]));
}

function sortedData() {
  return [...data].sort((left, right) => dayOrder[left.day] - dayOrder[right.day] || left.start.localeCompare(right.start));
}

function updateStats() {
  if (totalStat) {
    totalStat.textContent = String(data.length).padStart(2, '0');
  }

  if (daysStat) {
    daysStat.textContent = String(new Set(data.map(item => item.day)).size).padStart(2, '0');
  }

  if (nextStat) {
    const nextClass = sortedData()[0];
    nextStat.textContent = nextClass ? `${nextClass.day} ${nextClass.start}` : 'Ready to plan';
  }
}

function render() {
  rows.innerHTML = '';

  if (!data.length) {
    rows.innerHTML = '<tr><td colspan="6" class="empty-row">No classes yet. Add your first lecture to build the week.</td></tr>';
    updateStats();
    return;
  }

  sortedData().forEach(item => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${esc(item.course)}</td>
      <td><span class="day-pill">${esc(item.day)}</span></td>
      <td>${esc(item.start)}</td>
      <td>${esc(item.end)}</td>
      <td>${esc(item.room)}</td>
      <td class="actions">
        <button data-action="edit" data-id="${item.id}">Edit</button>
        <button data-action="del" data-id="${item.id}">Delete</button>
      </td>`;
    rows.appendChild(tr);
  });

  updateStats();
}

form.addEventListener('submit', event => {
  event.preventDefault();

  const entry = {};
  fields.forEach(field => {
    entry[field] = document.getElementById(field).value;
  });

  if (editId) {
    data = data.map(item => item.id === editId ? { id: editId, ...entry } : item);
    editId = null;
    submitBtn.textContent = 'Add Class';
  } else {
    entry.id = Date.now().toString();
    data.push(entry);
  }

  save();
  render();
  form.reset();
});

rows.addEventListener('click', event => {
  const button = event.target.closest('button[data-action]');
  if (!button) {
    return;
  }

  const id = button.dataset.id;

  if (button.dataset.action === 'edit') {
    const item = data.find(record => record.id === id);
    if (!item) {
      return;
    }

    fields.forEach(field => {
      document.getElementById(field).value = item[field];
    });

    editId = id;
    submitBtn.textContent = 'Update Class';
  }

  if (button.dataset.action === 'del') {
    if (!confirm('Delete this class?')) {
      return;
    }

    data = data.filter(record => record.id !== id);
    if (editId === id) {
      editId = null;
      submitBtn.textContent = 'Add Class';
      form.reset();
    }
    save();
    render();
  }
});

render();
