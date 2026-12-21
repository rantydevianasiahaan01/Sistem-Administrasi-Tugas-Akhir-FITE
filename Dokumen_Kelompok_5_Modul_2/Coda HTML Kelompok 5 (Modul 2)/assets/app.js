/* ==========================================================================
   Kelompok 5 - Sistem Administrasi TA FITE (APPL 2026)
   Interactive Coda Workspace Replica Application Logic
   ========================================================================== */

(function () {
  "use strict";

  const DATA = window.CODA_DOC_DATA;
  if (!DATA) {
    document.body.innerHTML = "<p style='padding:2rem;color:#b91c1c'>Gagal memuat data Coda (assets/coda-data.js tidak ditemukan).</p>";
    return;
  }

  const pagesMap = new Map();
  DATA.pages.forEach((p) => pagesMap.set(p.id, p));

  const collator = new Intl.Collator("id", { numeric: true, sensitivity: "base" });

  // DOM References
  const navTreeRoot = document.getElementById("navTreeRoot");
  const sidebarFilterInput = document.getElementById("sidebarFilterInput");
  const btnExpandAll = document.getElementById("btnExpandAll");
  const btnCollapseAll = document.getElementById("btnCollapseAll");
  const btnToggleSidebar = document.getElementById("btnToggleSidebar");
  const mobileBackdrop = document.getElementById("mobileBackdrop");
  const breadcrumbsEl = document.getElementById("breadcrumbs");
  const pageCoverEl = document.getElementById("pageCover");
  const pageCoverImg = document.getElementById("pageCoverImg");
  const pageHeroIcon = document.getElementById("pageHeroIcon");
  const pageHeroTitle = document.getElementById("pageHeroTitle");
  const pageMetaBar = document.getElementById("pageMetaBar");
  const pageToc = document.getElementById("pageToc");
  const pageTocLinks = document.getElementById("pageTocLinks");
  const subpagesSection = document.getElementById("subpagesSection");
  const subpagesGrid = document.getElementById("subpagesGrid");
  const subpagesCountLabel = document.getElementById("subpagesCountLabel");
  const canvasBody = document.getElementById("canvasBody");
  const pageFooterNav = document.getElementById("pageFooterNav");
  const liveAnnouncer = document.getElementById("liveAnnouncer");

  const btnWideLayout = document.getElementById("btnWideLayout");
  const btnThemeToggle = document.getElementById("btnThemeToggle");
  const btnOpenSearch = document.getElementById("btnOpenSearch");
  const btnTopSearch = document.getElementById("btnTopSearch");
  const btnCopyLink = document.getElementById("btnCopyLink");

  // Modals
  const rowModal = document.getElementById("rowDetailDialog");
  const rowModalTitle = document.getElementById("rowDetailTitle");
  const rowModalSub = document.getElementById("rowDetailSubtitle");
  const rowModalBody = document.getElementById("rowDetailBody");

  const searchDialog = document.getElementById("searchDialog");
  const searchGlobalInput = document.getElementById("searchGlobalInput");
  const searchResultsList = document.getElementById("searchResultsList");

  const lightboxDialog = document.getElementById("lightboxDialog");
  const lightboxImg = document.getElementById("lightboxImg");
  const lightboxCaption = document.getElementById("lightboxCaption");
  const lightboxDownload = document.getElementById("lightboxDownload");
  const btnZoomIn = document.getElementById("btnZoomIn");
  const btnZoomOut = document.getElementById("btnZoomOut");
  const btnZoomReset = document.getElementById("btnZoomReset");

  let currentPageId = null;
  let currentZoom = 1;
  const expandedNodes = new Set();

  // Initialize expanded root & main sections by default
  DATA.pages.forEach((p) => {
    if (!p.parentId || p.id === "canvas--HxtzO3vAk" || p.id === "canvas-v7aZM9pxkh" || p.id === "canvas-yYgXFmmsBE" || p.id === "canvas-hQH26LHmbQ") {
      if (p.childrenIds && p.childrenIds.length > 0) {
        expandedNodes.add(p.id);
      }
    }
  });

  // Progressive enhancement fallback for <dialog closedby="any"> light-dismiss
  if (!("closedBy" in HTMLDialogElement.prototype)) {
    const isOutside = (e, dlg) => {
      const r = dlg.getBoundingClientRect();
      return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    document.querySelectorAll('dialog[closedby="any"]').forEach((dlg) => {
      let pressedOut = false;
      dlg.addEventListener("pointerdown", (e) => { pressedOut = isOutside(e, dlg); });
      dlg.addEventListener("pointerup", (e) => { if (pressedOut && isOutside(e, dlg)) dlg.close(); });
    });
  }

  function escapeHtml(str) {
    return String(str ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function formatDateIndo(iso) {
    if (!iso) return "";
    try {
      const d = new Date(iso);
      return d.toLocaleDateString("id-ID", { day: "numeric", month: "short", year: "numeric" });
    } catch {
      return iso.slice(0, 10);
    }
  }

  // =========================================================================
  // 1. Sidebar Tree Rendering & Filtering
  // =========================================================================
  function buildSidebarTree(filterQuery = "") {
    const q = filterQuery.trim().toLowerCase();
    const visibleSet = new Set();

    if (q) {
      DATA.pages.forEach((p) => {
        if (p.name.toLowerCase().includes(q)) {
          let cur = p;
          while (cur) {
            visibleSet.add(cur.id);
            cur = cur.parentId ? pagesMap.get(cur.parentId) : null;
          }
        }
      });
    }

    function renderNodeList(pageIds, isRoot) {
      const ul = document.createElement("ul");
      ul.className = isRoot ? "nav-tree-list" : "nav-tree-children";

      pageIds.forEach((pid) => {
        if (q && !visibleSet.has(pid)) return;
        const page = pagesMap.get(pid);
        if (!page) return;

        const li = document.createElement("li");
        li.dataset.pageId = pid;

        const row = document.createElement("div");
        row.className = "nav-item-row" + (pid === currentPageId ? " active" : "");
        row.dataset.navRow = pid;

        const hasChildren = page.childrenIds && page.childrenIds.length > 0;
        const isOpen = q ? true : expandedNodes.has(pid);

        let childUl = null;
        if (hasChildren) {
          const caretBtn = document.createElement("button");
          caretBtn.type = "button";
          caretBtn.className = "nav-Caret-btn";
          caretBtn.setAttribute("aria-expanded", isOpen ? "true" : "false");
          caretBtn.setAttribute("aria-label", `Buka sub-halaman ${page.name}`);
          caretBtn.innerHTML = `<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 4l4 4-4 4"/></svg>`;
          caretBtn.addEventListener("click", (e) => {
            e.stopPropagation();
            const nowOpen = caretBtn.getAttribute("aria-expanded") !== "true";
            caretBtn.setAttribute("aria-expanded", nowOpen ? "true" : "false");
            if (nowOpen) expandedNodes.add(pid);
            else expandedNodes.delete(pid);
            if (childUl) childUl.hidden = !nowOpen;
          });
          row.appendChild(caretBtn);
        } else {
          const spacer = document.createElement("span");
          spacer.className = "nav-caret-spacer";
          row.appendChild(spacer);
        }

        const a = document.createElement("a");
        a.href = `#page=${pid}`;
        a.className = "nav-link";
        a.dataset.navPage = pid;
        a.title = page.name;

        if (page.icon) {
          const img = document.createElement("img");
          img.src = page.icon;
          img.alt = "";
          img.className = "nav-page-icon";
          img.loading = "lazy";
          a.appendChild(img);
        } else {
          const fb = document.createElement("span");
          fb.className = "nav-page-fallback-icon";
          fb.textContent = hasChildren ? "📁" : "📄";
          a.appendChild(fb);
        }

        const lbl = document.createElement("span");
        lbl.className = "nav-page-label";
        lbl.textContent = page.name;
        a.appendChild(lbl);

        if (hasChildren) {
          const cnt = document.createElement("span");
          cnt.className = "nav-badge-count";
          cnt.textContent = page.childrenIds.length;
          a.appendChild(cnt);
        }

        row.appendChild(a);
        li.appendChild(row);

        if (hasChildren) {
          childUl = renderNodeList(page.childrenIds, false);
          childUl.hidden = !isOpen;
          li.appendChild(childUl);
        }

        ul.appendChild(li);
      });
      return ul;
    }

    navTreeRoot.innerHTML = "";
    navTreeRoot.appendChild(renderNodeList(DATA.rootPageIds, true));
  }

  function ensureAncestorsExpanded(pid) {
    let cur = pagesMap.get(pid);
    let changed = false;
    while (cur && cur.parentId) {
      if (!expandedNodes.has(cur.parentId)) {
        expandedNodes.add(cur.parentId);
        changed = true;
      }
      cur = pagesMap.get(cur.parentId);
    }
    return changed;
  }

  function updateSidebarActiveState(pid) {
    const changed = ensureAncestorsExpanded(pid);
    if (changed) {
      buildSidebarTree(sidebarFilterInput.value);
    } else {
      navTreeRoot.querySelectorAll(".nav-item-row.active").forEach((el) => el.classList.remove("active"));
      const target = navTreeRoot.querySelector(`.nav-item-row[data-nav-row="${CSS.escape(pid)}"]`);
      if (target) {
        target.classList.add("active");
        target.scrollIntoView({ block: "nearest" });
      }
    }
  }

  // =========================================================================
  // 2. Interactive Coda Table & Card View Builder
  // =========================================================================
  function mountInteractiveTable(mountEl, tableId) {
    const tobj = DATA.tables[tableId];
    if (!tobj) return;

    const block = document.createElement("section");
    block.className = "coda-table-block";
    block.id = `table-${tableId}`;

    const captionId = `cap-${tableId}`;
    let currentLayout = tobj.defaultLayout === "card" ? "card" : "table";

    // Header bar
    const header = document.createElement("div");
    header.className = "coda-table-header";

    const titleWrap = document.createElement("div");
    titleWrap.className = "coda-table-title-wrap";

    const h3 = document.createElement("h3");
    h3.className = "coda-table-title";
    h3.textContent = tobj.name;

    const counter = document.createElement("span");
    counter.className = "coda-row-counter";
    counter.textContent = `${tobj.rowCount} baris`;

    titleWrap.append(h3, counter);

    // Controls: Search, Filter selects, View toggle, CSV export
    const controls = document.createElement("div");
    controls.className = "coda-table-controls";

    const searchInp = document.createElement("input");
    searchInp.type = "search";
    searchInp.className = "table-search-input";
    searchInp.placeholder = "Cari di tabel ini...";
    searchInp.setAttribute("aria-label", `Cari di tabel ${tobj.name}`);
    controls.appendChild(searchInp);

    const activeFilters = new Map(); // colIndex -> selectedValue
    tobj.filterCols.slice(0, 3).forEach((fc) => {
      const sel = document.createElement("select");
      sel.className = "table-filter-select";
      sel.setAttribute("aria-label", `Filter kolom ${fc.name}`);
      const optAll = document.createElement("option");
      optAll.value = "";
      optAll.textContent = `${fc.name}: Semua`;
      sel.appendChild(optAll);
      fc.values.forEach((val) => {
        const opt = document.createElement("option");
        opt.value = val;
        opt.textContent = val;
        sel.appendChild(opt);
      });
      sel.addEventListener("change", () => {
        if (sel.value) activeFilters.set(fc.colIndex, sel.value);
        else activeFilters.delete(fc.colIndex);
        applyTableFilters();
      });
      controls.appendChild(sel);
    });

    // View mode toggle (Table vs Cards)
    const viewToggle = document.createElement("div");
    viewToggle.className = "table-view-toggle";

    const btnTblView = document.createElement("button");
    btnTblView.type = "button";
    btnTblView.className = "view-mode-btn" + (currentLayout === "table" ? " active" : "");
    btnTblView.textContent = "Tabel";

    const btnCardView = document.createElement("button");
    btnCardView.type = "button";
    btnCardView.className = "view-mode-btn" + (currentLayout === "card" ? " active" : "");
    btnCardView.textContent = "Kartu";

    viewToggle.append(btnTblView, btnCardView);
    controls.appendChild(viewToggle);

    // Export CSV
    const btnCsv = document.createElement("button");
    btnCsv.type = "button";
    btnCsv.className = "table-export-btn";
    btnCsv.title = "Unduh tabel ini sebagai CSV";
    btnCsv.textContent = "CSV ↓";
    btnCsv.addEventListener("click", () => downloadTableCsv(tobj));
    controls.appendChild(btnCsv);

    header.append(titleWrap, controls);
    block.appendChild(header);

    // 1) Semantic Table Region
    const region = document.createElement("div");
    region.className = "table-scroll-region";
    region.setAttribute("role", "region");
    region.setAttribute("aria-labelledby", captionId);
    region.setAttribute("tabindex", "0");
    region.hidden = currentLayout !== "table";

    const table = document.createElement("table");
    table.className = "coda-data-table";
    table.id = `dom-tbl-${tableId}`;

    const caption = document.createElement("caption");
    caption.id = captionId;
    caption.textContent = tobj.name;
    table.appendChild(caption);

    const thead = document.createElement("thead");
    const headTr = document.createElement("tr");

    const expandTh = document.createElement("th");
    expandTh.scope = "col";
    expandTh.className = "col-expand-hdr";
    expandTh.setAttribute("aria-label", "Detail baris");
    headTr.appendChild(expandTh);

    tobj.columns.forEach((col, cIdx) => {
      const th = document.createElement("th");
      th.scope = "col";
      th.dataset.colIndex = String(cIdx);
      th.dataset.type = col.type === "number" ? "number" : "text";
      if (col.width && col.width >= 44) {
        th.style.minInlineSize = `${Math.min(col.width, 320)}px`;
      }

      if (col.type === "image") {
        th.textContent = col.name;
      } else {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "th-sort-btn";
        btn.setAttribute("aria-description", "Sortable");
        btn.innerHTML = `<span>${escapeHtml(col.name)}</span><svg class="sort-indicator" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M8 3v10M4 7l4-4 4 4"/></svg>`;
        btn.addEventListener("click", () => sortTableByColumn(th, btn));
        th.appendChild(btn);
      }
      headTr.appendChild(th);
    });

    thead.appendChild(headTr);
    table.appendChild(thead);

    const tbody = document.createElement("tbody");
    const trElementsByRowId = new Map();

    tobj.rows.forEach((row) => {
      const tr = document.createElement("tr");
      tr.dataset.rowId = row.id;

      const expTd = document.createElement("td");
      expTd.className = "td-expand-cell";
      const expBtn = document.createElement("button");
      expBtn.type = "button";
      expBtn.className = "row-expand-btn";
      expBtn.title = "Buka detail baris";
      expBtn.setAttribute("aria-label", `Buka detail baris ${row.name || row.index + 1}`);
      expBtn.innerHTML = `<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M10 2h4v4M6 14H2v-4M14 2L9.5 6.5M2 14l4.5-4.5"/></svg>`;
      expBtn.addEventListener("click", () => openRowDetailModal(tobj, row));
      expTd.appendChild(expBtn);
      tr.appendChild(expTd);

      row.cells.forEach((cell) => {
        const td = document.createElement("td");
        td.dataset.value = cell.sort ?? "";
        td.innerHTML = cell.html;
        tr.appendChild(td);
      });

      tbody.appendChild(tr);
      trElementsByRowId.set(row.id, tr);
    });

    table.appendChild(tbody);
    region.appendChild(table);
    block.appendChild(region);

    // 2) Card Layout Container
    const cardsGrid = document.createElement("div");
    cardsGrid.className = "coda-cards-grid";
    cardsGrid.hidden = currentLayout !== "card";
    const cardElementsByRowId = new Map();

    tobj.rows.forEach((row) => {
      const card = document.createElement("article");
      card.className = "coda-row-card";
      card.dataset.rowId = row.id;
      card.tabIndex = 0;
      card.setAttribute("role", "button");
      card.setAttribute("aria-label", `Detail kartu ${row.name || row.index + 1}`);

      tobj.columns.forEach((col, cIdx) => {
        const cell = row.cells[cIdx];
        if (!cell || (!cell.html && !cell.text)) return;
        const field = document.createElement("div");
        field.className = "crc-field";
        const lbl = document.createElement("div");
        lbl.className = "crc-label";
        lbl.textContent = col.name;
        const val = document.createElement("div");
        val.className = "crc-val";
        val.innerHTML = cell.html;
        field.append(lbl, val);
        card.appendChild(field);
      });

      card.addEventListener("click", (e) => {
        if (e.target.closest("a, img.zoomable-img")) return;
        openRowDetailModal(tobj, row);
      });
      card.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
          e.preventDefault();
          openRowDetailModal(tobj, row);
        }
      });

      cardsGrid.appendChild(card);
      cardElementsByRowId.set(row.id, card);
    });

    block.appendChild(cardsGrid);

    const emptyMsg = document.createElement("div");
    emptyMsg.className = "table-empty-filter";
    emptyMsg.hidden = true;
    emptyMsg.textContent = "Tidak ada baris yang cocok dengan pencarian atau filter.";
    block.appendChild(emptyMsg);

    // Sorting handler (moves existing DOM rows without innerHTML rebuild, preserving focus/state)
    function sortTableByColumn(th, button) {
      const direction = th.getAttribute("aria-sort") === "ascending" ? "descending" : "ascending";
      Array.from(headTr.cells).forEach((h) => h.removeAttribute("aria-sort"));
      th.setAttribute("aria-sort", direction);

      const cellIdx = th.cellIndex; // includes expand column offset automatically
      const type = th.dataset.type;
      const factor = direction === "ascending" ? 1 : -1;

      const rowsArr = Array.from(tbody.rows).map((tr) => ({
        tr,
        val: tr.cells[cellIdx]?.dataset.value ?? tr.cells[cellIdx]?.textContent.trim() ?? ""
      }));

      rowsArr.sort((a, b) => {
        if (type === "number") {
          const na = parseFloat(a.val);
          const nb = parseFloat(b.val);
          if (Number.isNaN(na) && Number.isNaN(nb)) return 0;
          if (Number.isNaN(na)) return 1;
          if (Number.isNaN(nb)) return -1;
          return factor * (na - nb);
        }
        return factor * collator.compare(a.val, b.val);
      });

      const applyOrder = () => {
        rowsArr.forEach(({ tr }) => {
          if (typeof tbody.moveBefore === "function") {
            tbody.moveBefore(tr, null);
          } else {
            tbody.appendChild(tr);
          }
          const card = cardElementsByRowId.get(tr.dataset.rowId);
          if (card) cardsGrid.appendChild(card);
        });
      };

      applyOrder();
      liveAnnouncer.textContent = `Diurutkan berdasarkan ${button.textContent.trim()} (${direction === "ascending" ? "naik" : "turun"})`;
    }

    // Search & filter handler
    function applyTableFilters() {
      const q = searchInp.value.trim().toLowerCase();
      let shown = 0;

      tobj.rows.forEach((row) => {
        let match = true;
        if (q) {
          match = row.cells.some((c) => c.text.toLowerCase().includes(q));
        }
        if (match && activeFilters.size > 0) {
          for (const [colIdx, fVal] of activeFilters.entries()) {
            const tags = row.cells[colIdx]?.tags || [];
            if (!tags.includes(fVal)) {
              match = false;
              break;
            }
          }
        }
        const tr = trElementsByRowId.get(row.id);
        const card = cardElementsByRowId.get(row.id);
        if (tr) tr.hidden = !match;
        if (card) card.hidden = !match;
        if (match) shown++;
      });

      counter.textContent = shown === tobj.rowCount ? `${tobj.rowCount} baris` : `${shown} / ${tobj.rowCount} baris`;
      emptyMsg.hidden = shown > 0;
    }

    searchInp.addEventListener("input", applyTableFilters);

    btnTblView.addEventListener("click", () => {
      currentLayout = "table";
      btnTblView.classList.add("active");
      btnCardView.classList.remove("active");
      region.hidden = false;
      cardsGrid.hidden = true;
    });

    btnCardView.addEventListener("click", () => {
      currentLayout = "card";
      btnCardView.classList.add("active");
      btnTblView.classList.remove("active");
      region.hidden = true;
      cardsGrid.hidden = false;
    });

    mountEl.replaceWith(block);
  }

  function downloadTableCsv(tobj) {
    const headers = tobj.columns.map((c) => `"${String(c.name).replace(/"/g, '""')}"`).join(",");
    const lines = [headers];
    tobj.rows.forEach((r) => {
      const vals = r.cells.map((c) => `"${String(c.text ?? "").replace(/"/g, '""')}"`);
      lines.push(vals.join(","));
    });
    const csvBlob = new Blob(["\uFEFF" + lines.join("\r\n")], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(csvBlob);
    const a = document.createElement("a");
    a.href = url;
    a.download = `${tobj.name.replace(/[^A-Za-z0-9_-]+/g, "_")}.csv`;
    a.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  // =========================================================================
  // 3. Row Detail Modal (<dialog>)
  // =========================================================================
  function openRowDetailModal(tobj, row) {
    const primaryText = row.name || row.cells[0]?.text || `Baris #${row.index + 1}`;
    rowModalTitle.textContent = primaryText;
    rowModalSub.textContent = `${tobj.name} · Baris ${row.index + 1} dari ${tobj.rowCount}`;

    const list = document.createElement("div");
    list.className = "row-detail-list";

    tobj.columns.forEach((col, idx) => {
      const cell = row.cells[idx];
      const item = document.createElement("div");
      item.className = "row-detail-item";

      const lbl = document.createElement("div");
      lbl.className = "rdi-label";
      lbl.textContent = col.name;

      const val = document.createElement("div");
      val.className = "rdi-value";
      val.innerHTML = cell && cell.html ? cell.html : "<span style='color:var(--text-muted)'>—</span>";

      item.append(lbl, val);
      list.appendChild(item);
    });

    rowModalBody.innerHTML = "";
    rowModalBody.appendChild(list);
    if (!rowModal.open) rowModal.showModal();
  }

  // =========================================================================
  // 4. Page Navigation & Rendering
  // =========================================================================
  function renderPage(pageId, options = {}) {
    const page = pagesMap.get(pageId) || pagesMap.get(DATA.defaultPageId) || DATA.pages[0];
    if (!page) return;
    currentPageId = page.id;

    document.title = `${page.name} — ${DATA.doc.name}`;

    // Update URL hash cleanly
    const newHash = `#page=${page.id}`;
    if (!options.skipHistory && window.location.hash !== newHash) {
      history.pushState({ pageId: page.id }, "", newHash);
    }

    updateSidebarActiveState(page.id);
    document.body.classList.remove("mobile-nav-open");

    // Cover Banner
    if (page.cover) {
      pageCoverImg.src = page.cover;
      pageCoverEl.hidden = false;
    } else {
      pageCoverEl.hidden = true;
      pageCoverImg.removeAttribute("src");
    }

    // Breadcrumbs
    breadcrumbsEl.innerHTML = "";
    page.breadcrumbs.forEach((crumb, idx) => {
      if (idx > 0) {
        const sep = document.createElement("span");
        sep.className = "crumb-sep";
        sep.textContent = "/";
        breadcrumbsEl.appendChild(sep);
      }
      const a = document.createElement("a");
      a.href = `#page=${crumb.id}`;
      a.dataset.navPage = crumb.id;
      a.className = "crumb-link" + (idx === page.breadcrumbs.length - 1 ? " current" : "");
      if (crumb.icon) {
        const ic = document.createElement("img");
        ic.src = crumb.icon;
        ic.alt = "";
        a.appendChild(ic);
      }
      const sp = document.createElement("span");
      sp.textContent = crumb.name;
      a.appendChild(sp);
      breadcrumbsEl.appendChild(a);
    });

    // Hero Icon & Title
    if (page.icon) {
      pageHeroIcon.src = page.icon;
      pageHeroIcon.hidden = false;
    } else {
      pageHeroIcon.hidden = true;
    }
    pageHeroTitle.textContent = page.name;

    // Meta info bar
    const metaParts = [];
    if (page.updatedBy || page.createdBy) {
      metaParts.push(`<span class="page-meta-item">👤 Diperbarui oleh <strong>${escapeHtml(page.updatedBy || page.createdBy)}</strong></span>`);
    }
    if (page.updatedAt) {
      metaParts.push(`<span class="page-meta-item">🕒 ${escapeHtml(formatDateIndo(page.updatedAt))}</span>`);
    }
    if (page.tableIds.length > 0) {
      metaParts.push(`<span class="page-meta-item">📊 ${page.tableIds.length} tabel interaktif</span>`);
    }
    if (page.childrenIds.length > 0) {
      metaParts.push(`<span class="page-meta-item">📂 ${page.childrenIds.length} sub-halaman</span>`);
    }
    pageMetaBar.innerHTML = metaParts.join("");

    // TOC Outline (shown if >= 2 headings or tables)
    const outlineItems = [];
    page.headings.forEach((h) => {
      if (h.text.toLowerCase() !== page.name.toLowerCase()) {
        outlineItems.push({ href: `#${h.id}`, label: h.text });
      }
    });
    page.tableIds.forEach((tid) => {
      const t = DATA.tables[tid];
      if (t) outlineItems.push({ href: `#table-${tid}`, label: `📊 ${t.name}` });
    });

    if (outlineItems.length >= 2) {
      pageTocLinks.innerHTML = "";
      outlineItems.forEach((it) => {
        const pill = document.createElement("a");
        pill.href = it.href;
        pill.className = "toc-pill";
        pill.textContent = it.label;
        pill.addEventListener("click", (e) => {
          e.preventDefault();
          const targetEl = document.querySelector(it.href);
          if (targetEl) targetEl.scrollIntoView({ behavior: "smooth", block: "start" });
        });
        pageTocLinks.appendChild(pill);
      });
      pageToc.hidden = false;
    } else {
      pageToc.hidden = true;
    }

    // Subpages Directory Cards
    if (page.childrenIds && page.childrenIds.length > 0) {
      subpagesCountLabel.textContent = `Sub-Halaman (${page.childrenIds.length})`;
      subpagesGrid.innerHTML = "";
      page.childrenIds.forEach((cid) => {
        const child = pagesMap.get(cid);
        if (!child) return;
        const card = document.createElement("a");
        card.href = `#page=${child.id}`;
        card.dataset.navPage = child.id;
        card.className = "subpage-card";

        if (child.icon) {
          const ic = document.createElement("img");
          ic.src = child.icon;
          ic.alt = "";
          ic.className = "subpage-card-icon";
          card.appendChild(ic);
        } else {
          const fb = document.createElement("span");
          fb.className = "subpage-card-fallback";
          fb.textContent = child.childrenIds.length > 0 ? "📁" : "📄";
          card.appendChild(fb);
        }

        const body = document.createElement("div");
        body.className = "subpage-card-body";
        const title = document.createElement("div");
        title.className = "subpage-card-title";
        title.textContent = child.name;

        const subInfo = [];
        if (child.childrenIds.length > 0) subInfo.push(`${child.childrenIds.length} sub-halaman`);
        if (child.tableIds.length > 0) subInfo.push(`${child.tableIds.length} tabel`);
        if (subInfo.length === 0) subInfo.push("Dokumen & Artefak");

        const meta = document.createElement("div");
        meta.className = "subpage-card-meta";
        meta.textContent = subInfo.join(" · ");

        body.append(title, meta);
        card.appendChild(body);
        subpagesGrid.appendChild(card);
      });
      subpagesSection.hidden = false;
    } else {
      subpagesSection.hidden = true;
    }

    // Canvas Body & Interactive Tables Mount
    canvasBody.innerHTML = page.html;
    canvasBody.querySelectorAll(".coda-table-mount[data-table-id]").forEach((mountEl) => {
      mountInteractiveTable(mountEl, mountEl.dataset.tableId);
    });

    // Prev / Next Page Footer
    pageFooterNav.innerHTML = "";
    const prevPage = DATA.pages[page.order - 1];
    const nextPage = DATA.pages[page.order + 1];

    if (prevPage) {
      const prevA = document.createElement("a");
      prevA.href = `#page=${prevPage.id}`;
      prevA.dataset.navPage = prevPage.id;
      prevA.className = "pfn-card prev";
      prevA.innerHTML = `<span class="pfn-dir">← Halaman Sebelumnya</span><span class="pfn-title">${escapeHtml(prevPage.name)}</span>`;
      pageFooterNav.appendChild(prevA);
    } else {
      pageFooterNav.appendChild(document.createElement("div"));
    }

    if (nextPage) {
      const nextA = document.createElement("a");
      nextA.href = `#page=${nextPage.id}`;
      nextA.dataset.navPage = nextPage.id;
      nextA.className = "pfn-card next";
      nextA.innerHTML = `<span class="pfn-dir">Halaman Berikutnya →</span><span class="pfn-title">${escapeHtml(nextPage.name)}</span>`;
      pageFooterNav.appendChild(nextA);
    }

    // Scroll handling
    if (options.focusTableId) {
      const tblEl = document.getElementById(`table-${options.focusTableId}`);
      if (tblEl) {
        tblEl.scrollIntoView({ behavior: "smooth", block: "start" });
        if (options.openRowId) {
          const tobj = DATA.tables[options.focusTableId];
          const rowObj = tobj?.rows.find((r) => r.id === options.openRowId);
          if (rowObj) openRowDetailModal(tobj, rowObj);
        }
        return;
      }
    }
    window.scrollTo({ top: 0, behavior: "instant" in window ? "instant" : "auto" });
  }

  // =========================================================================
  // 5. Global Command Palette Search (Ctrl+K / Cmd+K)
  // =========================================================================
  function highlightQuery(text, q) {
    const safe = escapeHtml(text);
    if (!q) return safe;
    const escapedQ = q.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
    return safe.replace(new RegExp(`(${escapedQ})`, "gi"), '<mark class="search-hl">$1</mark>');
  }

  function renderGlobalSearchResults(query) {
    const q = query.trim().toLowerCase();
    searchResultsList.innerHTML = "";

    let matches = [];
    if (!q) {
      matches = DATA.searchIndex.filter((it) => it.kind === "page").slice(0, 25);
    } else {
      const tokens = q.split(/\s+/).filter(Boolean);
      for (const item of DATA.searchIndex) {
        const hayTitle = item.title.toLowerCase();
        const hayPath = (item.path || "").toLowerCase();
        const haySnip = (item.snippet || "").toLowerCase();
        let score = 0;
        let allMatch = true;
        for (const tk of tokens) {
          const inTitle = hayTitle.includes(tk);
          const inPath = hayPath.includes(tk);
          const inSnip = haySnip.includes(tk);
          if (!inTitle && !inPath && !inSnip) {
            allMatch = false;
            break;
          }
          if (inTitle) score += hayTitle.startsWith(tk) ? 25 : 15;
          if (inPath) score += 5;
          if (inSnip) score += 3;
        }
        if (allMatch) {
          if (item.kind === "page") score += 8;
          else if (item.kind === "table") score += 4;
          matches.push({ item, score });
        }
      }
      matches.sort((a, b) => b.score - a.score);
      matches = matches.slice(0, 45).map((m) => m.item);
    }

    if (matches.length === 0) {
      searchResultsList.innerHTML = `<div style="padding:24px;text-align:center;color:var(--text-muted)">Tidak ditemukan hasil untuk "<strong>${escapeHtml(query)}</strong>".</div>`;
      return;
    }

    const firstToken = q.split(/\s+/)[0] || "";
    matches.forEach((it) => {
      const a = document.createElement("a");
      a.href = `#page=${it.pageId}`;
      a.className = "search-result-item";

      const badgeLabel = it.kind === "page" ? "Halaman" : it.kind === "table" ? "Tabel" : "Baris Data";
      const subPath = it.kind === "row" ? `${it.path} › ${it.tableName}` : it.path;

      a.innerHTML = `
        <div class="sri-top">
          <span class="sri-badge kind-${it.kind}">${badgeLabel}</span>
          <span class="sri-title">${highlightQuery(it.title, firstToken)}</span>
        </div>
        <div class="sri-path">${escapeHtml(subPath)}</div>
        ${it.snippet ? `<div class="sri-snippet">${highlightQuery(it.snippet.slice(0, 200), firstToken)}</div>` : ""}
      `;

      a.addEventListener("click", (e) => {
        e.preventDefault();
        searchDialog.close();
        renderPage(it.pageId, {
          focusTableId: it.tableId || null,
          openRowId: it.rowId || null
        });
      });

      searchResultsList.appendChild(a);
    });
  }

  function openSearchModal() {
    renderGlobalSearchResults(searchGlobalInput.value);
    if (!searchDialog.open) searchDialog.showModal();
    searchGlobalInput.focus();
    searchGlobalInput.select();
  }

  // =========================================================================
  // 6. Image Lightbox Zoom Viewer (<dialog>)
  // =========================================================================
  function setLightboxZoom(z) {
    currentZoom = Math.min(4, Math.max(0.4, z));
    lightboxImg.style.transform = `scale(${currentZoom})`;
    btnZoomReset.textContent = `${Math.round(currentZoom * 100)}%`;
  }

  function openLightbox(src, altText) {
    lightboxImg.src = src;
    lightboxImg.alt = altText || "Pratinjau Gambar";
    lightboxCaption.textContent = altText || "Pratinjau Gambar";
    lightboxDownload.href = src;
    setLightboxZoom(1);
    if (!lightboxDialog.open) lightboxDialog.showModal();
  }

  btnZoomIn.addEventListener("click", () => setLightboxZoom(currentZoom + 0.25));
  btnZoomOut.addEventListener("click", () => setLightboxZoom(currentZoom - 0.25));
  btnZoomReset.addEventListener("click", () => setLightboxZoom(1));

  // =========================================================================
  // 7. Global Event Listeners & Keyboard Shortcuts
  // =========================================================================
  document.addEventListener("click", (e) => {
    const navEl = e.target.closest("[data-nav-page]");
    if (navEl) {
      e.preventDefault();
      if (rowModal.open) rowModal.close();
      renderPage(navEl.dataset.navPage);
      return;
    }

    const zoomImg = e.target.closest("img.zoomable-img");
    if (zoomImg) {
      e.preventDefault();
      openLightbox(zoomImg.src, zoomImg.alt);
    }
  });

  sidebarFilterInput.addEventListener("input", () => {
    buildSidebarTree(sidebarFilterInput.value);
  });

  btnExpandAll.addEventListener("click", () => {
    DATA.pages.forEach((p) => {
      if (p.childrenIds && p.childrenIds.length > 0) expandedNodes.add(p.id);
    });
    buildSidebarTree(sidebarFilterInput.value);
  });

  btnCollapseAll.addEventListener("click", () => {
    expandedNodes.clear();
    buildSidebarTree(sidebarFilterInput.value);
  });

  btnToggleSidebar.addEventListener("click", () => {
    if (window.innerWidth <= 900) {
      document.body.classList.toggle("mobile-nav-open");
    } else {
      document.body.classList.toggle("sidebar-collapsed");
    }
  });

  mobileBackdrop.addEventListener("click", () => {
    document.body.classList.remove("mobile-nav-open");
  });

  btnWideLayout.addEventListener("click", () => {
    const isWide = document.body.classList.toggle("wide-layout");
    btnWideLayout.setAttribute("aria-pressed", isWide ? "true" : "false");
    localStorage.setItem("coda_wide_layout", isWide ? "1" : "0");
  });

  btnThemeToggle.addEventListener("click", () => {
    const isDark = document.documentElement.getAttribute("data-theme") === "dark";
    const next = isDark ? "light" : "dark";
    document.documentElement.setAttribute("data-theme", next);
    localStorage.setItem("coda_theme", next);
  });

  btnOpenSearch.addEventListener("click", openSearchModal);
  btnTopSearch.addEventListener("click", openSearchModal);
  searchGlobalInput.addEventListener("input", () => renderGlobalSearchResults(searchGlobalInput.value));

  btnCopyLink.addEventListener("click", () => {
    navigator.clipboard?.writeText(window.location.href).then(() => {
      const orig = btnCopyLink.textContent;
      btnCopyLink.textContent = "Tersalin ✓";
      setTimeout(() => { btnCopyLink.textContent = orig; }, 1600);
    });
  });

  document.addEventListener("keydown", (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
      e.preventDefault();
      openSearchModal();
    }
  });

  window.addEventListener("hashchange", () => {
    const pid = parseHashPageId();
    if (pid && pid !== currentPageId) {
      renderPage(pid, { skipHistory: true });
    }
  });

  function parseHashPageId() {
    const h = window.location.hash || "";
    const m = h.match(/page=([A-Za-z0-9_-]+)/);
    if (m && pagesMap.has(m[1])) return m[1];
    return null;
  }

  // Restore saved preferences
  if (localStorage.getItem("coda_theme") === "dark") {
    document.documentElement.setAttribute("data-theme", "dark");
  }
  if (localStorage.getItem("coda_wide_layout") === "1") {
    document.body.classList.add("wide-layout");
  }

  // Sync footer statistics from live data
  const sidebarStatsPill = document.getElementById("sidebarStatsPill");
  if (sidebarStatsPill && DATA.doc?.stats) {
    const { pageCount, tableCount, totalRowCount } = DATA.doc.stats;
    const fmt = (n) => Number(n || 0).toLocaleString("id-ID");
    sidebarStatsPill.textContent = `${fmt(pageCount)} Halaman · ${fmt(tableCount)} Tabel · ${fmt(totalRowCount)} Baris`;
  }

  // Boot
  const initialPageId = parseHashPageId() || DATA.defaultPageId;
  ensureAncestorsExpanded(initialPageId);
  buildSidebarTree("");
  renderPage(initialPageId, { skipHistory: true });
})();
