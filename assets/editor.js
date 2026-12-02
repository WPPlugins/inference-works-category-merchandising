/* global iwcatEditor, jQuery, wp */
(() => {
    'use strict';
    const { __, sprintf } = wp.i18n;
    const root = document.getElementById('iwcat-editor');
    if (!root) return;
    const $ = id => document.getElementById('iwcat-' + id);
    const grid = $('products');
    let page = 1, pages = 1, revision = '', busy = false, undo = false, retry = null;
    const selected = () => [...grid.querySelectorAll('input:checked')].map(el => Number(el.value));
    const status = (text, error = false) => { $('status').textContent = text; $('status').dataset.error = error; };
    const lock = value => {
        busy = value; grid.setAttribute('aria-busy', String(value));
        root.querySelectorAll('button,input').forEach(el => { el.disabled = value; });
        $('prev').disabled = value || page <= 1; $('next').disabled = value || page >= pages;
        $('undo').disabled = value || !undo;
    };
    async function api(method, data) {
        const url = new URL(iwcatEditor.url + root.dataset.term);
        if (method === 'GET') { url.searchParams.set('page', page); url.searchParams.set('search', $('search').value); }
        const res = await fetch(url, {method, credentials: 'same-origin', headers: {'X-WP-Nonce': iwcatEditor.nonce, 'Content-Type': 'application/json'}, body: data ? JSON.stringify(data) : undefined});
        const json = await res.json(); if (!res.ok) throw new Error(json.message || __( 'Save failed', 'inference-works-category-merchandising' )); return json;
    }
    function text(tag, value) { const el = document.createElement(tag); el.textContent = value; return el; }
    async function load(focusId) {
        lock(true); status(__( 'Loading…', 'inference-works-category-merchandising' ));
        try {
            const result = await api('GET'); revision = result.revision; pages = result.pages || 1;
            grid.replaceChildren();
            result.items.forEach((item, index) => {
                const card = document.createElement('li'); card.className = 'iwcat-card'; card.dataset.id = item.id;
                const image = document.createElement('img'); image.src = item.image; image.alt = ''; image.loading = 'lazy'; card.append(image);
                const label = document.createElement('label'); const check = document.createElement('input'); check.type = 'checkbox'; check.value = item.id;
                label.append(check, document.createTextNode(' ' + item.name)); card.append(label);
                card.append(text('p', 'SKU: ' + (item.sku || '—')), text('p', item.price || __( 'No price', 'inference-works-category-merchandising' )), text('p', ({instock:__( 'In stock', 'inference-works-category-merchandising' ),outofstock:__( 'Out of stock', 'inference-works-category-merchandising' ),onbackorder:__( 'On backorder', 'inference-works-category-merchandising' )})[item.stock] || item.stock));
                card.append(text('p', (item.pinned ? '📌 ' + __( 'Pinned', 'inference-works-category-merchandising' ) + ' · ' : '') + '#' + ((page - 1) * 48 + index + 1)));
                const handle = text('button', '↕ ' + __( 'Drag', 'inference-works-category-merchandising' )); handle.type = 'button'; handle.className = 'button iwcat-handle'; handle.setAttribute('aria-label', /* translators: %s: product name. */ sprintf( __( 'Move %s with Alt and the arrow keys', 'inference-works-category-merchandising' ), item.name )); card.append(handle);
                card.addEventListener('keydown', event => {
                    if (busy || !event.altKey || !['ArrowUp','ArrowDown'].includes(event.key)) return;
                    event.preventDefault(); const pos = (page - 1) * 48 + index + 1 + (event.key === 'ArrowUp' ? -1 : 1);
                    mutate({operation:'move', ids:[item.id], position:Math.max(1,pos)}, item.id);
                });
                grid.append(card);
            });
            $('page').textContent = /* translators: 1: current page, 2: number of pages, 3: number of products. */ sprintf( __( 'Page %1$d of %2$d · products: %3$d', 'inference-works-category-merchandising' ), page, pages, result.total );
            status(__( 'Saved · list up to date', 'inference-works-category-merchandising' )); $('retry').hidden = true;
            if (focusId) grid.querySelector(`[data-id="${focusId}"] input`)?.focus();
        } catch (error) { status(error.message + ' — ' + __( 'retry', 'inference-works-category-merchandising' ), true); retry = () => load(focusId); $('retry').hidden = false; }
        finally { lock(false); }
    }
    async function mutate(data, focusId) {
        if (busy) return;
        if (data.ids && !data.ids.length) { status(__( 'Select at least one product.', 'inference-works-category-merchandising' ), true); return; }
        lock(true); status(__( 'Saving…', 'inference-works-category-merchandising' ));
        try { await api('POST', {...data, revision}); undo = data.operation !== 'undo'; busy = false; await load(focusId); }
        catch (error) { status(error.message + ' — ' + __( 'retry or reload the page', 'inference-works-category-merchandising' ), true); retry = () => mutate(data, focusId); $('retry').hidden = false; lock(false); }
    }
    $('move').onclick = () => mutate({operation:'move',ids:selected(),position:Number($('position').value)});
    $('pin').onclick = () => mutate({operation:'pin',ids:selected(),pinned:true});
    $('unpin').onclick = () => mutate({operation:'pin',ids:selected(),pinned:false});
    $('undo').onclick = () => mutate({operation:'undo'});
    $('find').onclick = () => {page = 1; load();};
    $('search').onkeydown = event => {if (event.key === 'Enter') {event.preventDefault(); page = 1; load();}};
    $('prev').onclick = () => {page--; load();}; $('next').onclick = () => {page++; load();};
    $('retry').onclick = () => {if (retry) retry();};
    jQuery(grid).sortable({handle:'.iwcat-handle',cancel:'input,textarea,select,option',placeholder:'iwcat-placeholder', tolerance:'pointer',
        start: (_event, ui) => {ui.item.data('selected', selected());},
        update: (_event, ui) => {
            const id = Number(ui.item.attr('data-id')), group = ui.item.data('selected');
            const position = (page - 1) * 48 + ui.item.index() + 1;
            mutate({operation:'move',ids:group.includes(id) ? group : [id],position}, id);
        }
    });
    load();
})();
