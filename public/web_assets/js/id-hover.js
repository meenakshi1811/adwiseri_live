/*
 * Data tables: a name column shows just the name; its ID appears when the mouse is over it.
 *
 * Columns marked in the header with data-id-hover (or, for DataTables columns built in JS, the
 * class "id-hover" on their cells) have the trailing "(ID)" taken out of each cell's text and put
 * in the cell's hover title instead: "Rahul Sharma (125)" shows "Rahul Sharma", and hovering it
 * shows "ID: 125". data-id-hover="Sub ID" changes the label ("Sub ID: 12").
 *
 * Columns whose content is the ID itself (Sub (ID), App ID, Referred To (Sub ID) …) are not
 * marked and keep showing it. Cells drawn later (DataTables pages, filters, AJAX) are handled too.
 */
(function (global) {
  'use strict';

  // The trailing "(125)", "(SUB-12)", "(C0042)": something with a digit, without spaces.
  var TRAILING_ID = /\s*\(\s*([A-Za-z#_\-]*\d[A-Za-z0-9#_\-\/]*)\s*\)\s*$/;
  var timer = null;

  function moveId(cell, label) {
    if (cell.hasAttribute('data-id-done')) {
      return;
    }
    cell.setAttribute('data-id-done', '');

    var walker = document.createTreeWalker(cell, NodeFilter.SHOW_TEXT, null);
    var nodes = [];
    while (walker.nextNode()) {
      nodes.push(walker.currentNode);
    }
    var id = null;
    nodes.forEach(function (node) {
      var match = node.nodeValue.match(TRAILING_ID);
      if (match) {
        id = id || match[1];
        node.nodeValue = node.nodeValue.replace(TRAILING_ID, '');
      }
    });
    if (!id) {
      return;
    }

    var text = (label || 'ID') + ': ' + id;
    var current = cell.getAttribute('data-bs-original-title') || cell.getAttribute('title') || '';
    // Keep a full name shown on hover (long names are cut short in the cell), and add the ID to it.
    var title = current && current.indexOf(id) === -1 ? current + ' (' + text + ')' : (current || text);
    cell.setAttribute('title', title);
    if (cell.hasAttribute('data-bs-original-title')) {
      cell.setAttribute('data-bs-original-title', title);
      var tip = global.bootstrap && global.bootstrap.Tooltip && global.bootstrap.Tooltip.getInstance
        ? global.bootstrap.Tooltip.getInstance(cell) : null;
      if (tip && typeof tip.setContent === 'function') {
        try { tip.setContent({ '.tooltip-inner': title }); } catch (e) {}
      }
      cell.removeAttribute('title');
    }
    cell.classList.add('has-id-hover');
  }

  function processTable(table) {
    var headRow = table.tHead && table.tHead.rows.length ? table.tHead.rows[table.tHead.rows.length - 1] : null;
    var marked = [];
    if (headRow) {
      Array.prototype.forEach.call(headRow.cells, function (th, index) {
        if (th.hasAttribute('data-id-hover')) {
          marked.push({ index: index, label: th.getAttribute('data-id-hover') || 'ID' });
        }
      });
    }
    Array.prototype.forEach.call(table.tBodies, function (body) {
      Array.prototype.forEach.call(body.rows, function (row) {
        marked.forEach(function (col) {
          var cell = row.cells[col.index];
          if (cell && cell.colSpan === 1) {
            moveId(cell, col.label);
          }
        });
      });
    });
    Array.prototype.forEach.call(table.querySelectorAll('tbody td.id-hover'), function (cell) {
      moveId(cell, 'ID');
    });
  }

  function run() {
    var tables = document.querySelectorAll('table');
    Array.prototype.forEach.call(tables, function (table) {
      if (table.querySelector('th[data-id-hover], td.id-hover')) {
        processTable(table);
      }
    });
  }

  function schedule() {
    clearTimeout(timer);
    timer = setTimeout(run, 60);
  }

  if (!document.getElementById('id-hover-style')) {
    var style = document.createElement('style');
    style.id = 'id-hover-style';
    style.textContent = 'td.has-id-hover{cursor:help}';
    document.head.appendChild(style);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', run);
  } else {
    run();
  }
  global.addEventListener('load', run);
  // Rows added later: DataTables redraws (paging, search, AJAX) and tables filled by script.
  if (global.jQuery) {
    global.jQuery(document).on('draw.dt', schedule);
  }
  if ('MutationObserver' in global) {
    new MutationObserver(function (mutations) {
      for (var i = 0; i < mutations.length; i++) {
        var target = mutations[i].target;
        if (target.nodeType === 1 && (target.closest('table') || target.querySelector && target.querySelector('table'))) {
          schedule();
          return;
        }
      }
    }).observe(document.documentElement, { childList: true, subtree: true });
  }

  global.AdwiseriIdHover = { run: run };
})(window);
