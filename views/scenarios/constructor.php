<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Конструктор Telegram-бота</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/drawflow/dist/drawflow.min.css" rel="stylesheet">
  <style>
    html, body { margin: 0; height: 100%; overflow: hidden; }
    #drawflow { height: 100%; width: 100%; background: #f8f9fa; }

    .drawflow-node .title-box {
      background: #0d6efd;
      color: #fff;
      padding: 5px;
      font-weight: bold;
      text-align: center;
    }

    .drawflow-node .box {
      padding: 5px;
    }

    .node-buttons button {
      margin: 2px;
    }

    .offcanvas-body input, .offcanvas-body textarea {
      margin-bottom: 10px;
    }

    .btn-add {
      position: fixed;
      top: 15px;
      left: 15px;
      z-index: 1000;
    }
  </style>
</head>
<body>

<!-- Drawflow -->
<div id="drawflow" class="drawflow"></div>

<!-- Кнопка добавления -->
<button class="btn btn-success btn-add" onclick="addMessageNode()">➕ Новый блок</button>

<!-- Панель редактирования блока -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="editPanel">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title">Редактировать блок</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
    <label>Текст сообщения</label>
    <textarea class="form-control" id="nodeText"></textarea>

    <label class="mt-3">Кнопки</label>
    <div id="buttonsContainer"></div>

    <button class="btn btn-sm btn-primary mt-2" onclick="addButton()">Добавить кнопку</button>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/drawflow/dist/drawflow.min.js"></script>

<script>
const editor = new Drawflow(document.getElementById("drawflow"));
editor.start();

let nodeCount = 0;
let currentEditId = null;
const offcanvas = new bootstrap.Offcanvas('#editPanel');

// Добавить новый блокhttps://helpseller.ru/__HR/views/scenarios/constructor.php
function addMessageNode() {
  const parentId = 'node' + (++nodeCount);
  const parentData = { text: 'Введите сообщение...', buttons: [] };

  const parentX = 200;
  const parentY = 100;

  const parentHtml = generateNodeHTML(parentData);
  editor.addNode('message', 1, 5, parentX, parentY, parentId, parentData, parentHtml);

  // Добавим 5 дочерних блоков под родителем
  for (let i = 0; i < 5; i++) {
    const childId = 'node' + (++nodeCount);
    const childData = { text: 'Ответ ' + (i + 1), buttons: [] };
    const childHtml = `
      <div>
        <div class="title-box bg-secondary">Ответ</div>
        <div class="box"><p>${childData.text}</p></div>
      </div>
    `;

    // Добавляем дочерний узел
    editor.addNode('answer', 1, 1, parentX + i * 140 - 140, parentY + 200, childId, childData, childHtml);

    // Связываем родителя с дочерним блоком
    editor.addConnection(parentId, childId, i + 1, 1);
  }
}


// Сгенерировать HTML для узла
function generateNodeHTML(data) {
  let buttons = '';
  data.buttons.forEach(btn => {
    buttons += `<button class="btn btn-sm btn-outline-secondary me-1">${btn}</button>`;
  });

  return `
    <div>
      <div class="title-box">Сообщение</div>
      <div class="box">
        <p>${data.text}</p>
        <div class="node-buttons">${buttons}</div>
      </div>
    </div>`;
}

// При выборе узла — открыть оффканвас
editor.on('nodeSelected', function(id) {
  const node = editor.getNodeFromId(id);
  currentEditId = id;

  document.getElementById('nodeText').value = node.data.text;

  const container = document.getElementById('buttonsContainer');
  container.innerHTML = '';
  node.data.buttons.forEach((btn, i) => {
    container.innerHTML += `
      <div class="input-group mb-1">
        <input class="form-control" value="${btn}" onchange="updateButton(${i}, this.value)">
        <button class="btn btn-outline-danger" onclick="removeButton(${i})">✖</button>
      </div>`;
  });

  offcanvas.show();
});

// Обновление текста сообщения
document.getElementById('nodeText').addEventListener('input', function() {
  if (!currentEditId) return;
  const node = editor.getNodeFromId(currentEditId);
  node.data.text = this.value;
  updateNodeHTML(currentEditId);
});

// Добавить кнопку
function addButton() {
  const node = editor.getNodeFromId(currentEditId);
  node.data.buttons.push("Новая кнопка");
  updateNodeHTML(currentEditId);
  editor.trigger('nodeSelected', currentEditId);
}

// Обновить текст кнопки
function updateButton(index, value) {
  const node = editor.getNodeFromId(currentEditId);
  node.data.buttons[index] = value;
  updateNodeHTML(currentEditId);
}

// Удалить кнопку
function removeButton(index) {
  const node = editor.getNodeFromId(currentEditId);
  node.data.buttons.splice(index, 1);
  updateNodeHTML(currentEditId);
  editor.trigger('nodeSelected', currentEditId);
}

// Обновить HTML узла
function updateNodeHTML(id) {
  const node = editor.getNodeFromId(id);
  node.html = generateNodeHTML(node.data);
  editor.updateNodeDataFromId(id, node.data);
  editor.updateNodeFromId(id);
}
</script>

</body>
</html>
