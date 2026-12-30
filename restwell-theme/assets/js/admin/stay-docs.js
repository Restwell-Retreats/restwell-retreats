/**
 * Your stay, wp-admin: turns a chosen PDF into book pages in this browser and sends them to the site.
 * Nothing guests see changes until the last step succeeds.
 */
const app = document.getElementById('rw-stay-docs-app');
const cfg = app ? app.dataset : {};
let pdfjs = null;

async function post(action, fields) {
	const body = new FormData();
	body.append('action', action);
	body.append('nonce', cfg.nonce);
	for (const [key, value] of Object.entries(fields)) {
		if (Array.isArray(value)) body.append(key, value[0], value[1]);
		else body.append(key, value);
	}
	const res = await fetch(cfg.ajax, { method: 'POST', body, credentials: 'same-origin' });
	const json = await res.json().catch(() => null);
	if (!res.ok || !json || !json.success) {
		throw new Error((json && json.data && json.data.message) || 'The site did not accept that. Please try again.');
	}
	return json.data || {};
}

async function picture(page, width, quality) {
	const base = page.getViewport({ scale: 1 });
	const viewport = page.getViewport({ scale: width / base.width });
	const canvas = document.createElement('canvas');
	canvas.width = Math.round(viewport.width);
	canvas.height = Math.round(viewport.height);
	await page.render({ canvas, canvasContext: canvas.getContext('2d'), viewport }).promise;
	const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', quality));
	canvas.width = canvas.height = 0;
	return blob;
}

/** Words and links for one page: links for the book, blocks as a first draft of the text version. */
async function words(page) {
	const [x0, y0, x1, y1] = page.view;
	const W = x1 - x0;
	const H = y1 - y0;
	const [content, annotations] = await Promise.all([page.getTextContent(), page.getAnnotations()]);
	const raw = annotations.filter((a) => a.url && /^(https?:|mailto:|tel:)/i.test(a.url));
	const inside = (item, a, dy) => {
		const x = item.transform[4] + item.width / 2;
		const y = item.transform[5] + dy;
		return x >= a.rect[0] && x <= a.rect[2] && y >= a.rect[1] && y <= a.rect[3];
	};
	const links = raw.map((a) => ({
		href: a.url,
		label:
			content.items.filter((i) => i.str.trim() && inside(i, a, 3)).map((i) => i.str).join(' ').trim() ||
			a.url.replace(/^(mailto:|tel:|https?:\/\/)/, ''),
		l: ((Math.min(a.rect[0], a.rect[2]) - x0) / W) * 100,
		t: ((H - (Math.max(a.rect[1], a.rect[3]) - y0)) / H) * 100,
		w: (Math.abs(a.rect[2] - a.rect[0]) / W) * 100,
		h: (Math.abs(a.rect[3] - a.rect[1]) / H) * 100,
	}));
	const blocks = [];
	let block = null;
	let lastY = null;
	let lastH = 0;
	for (const item of content.items) {
		if (!item.str) continue;
		const y = item.transform[5];
		const height = Math.abs(item.transform[3]) || lastH;
		const gap = lastY === null ? 0 : lastY - y;
		if (!block || Math.abs(height - lastH) > 2.5 || gap > lastH * 1.75 || gap < -4 || /^[•\u2022]/.test(item.str)) {
			block = { tag: height > 15.5 ? 'h2' : 'p', parts: [] };
			blocks.push(block);
		} else if (gap > 2 && block.parts.length && !/\s$/.test(block.parts[block.parts.length - 1].t)) {
			block.parts.push({ t: ' ' });
		}
		const link = item.str.trim() && raw.find((a) => inside(item, a, height / 3));
		block.parts.push(link ? { t: item.str, href: link.url } : { t: item.str });
		if (item.str.trim()) {
			lastY = y;
			lastH = height;
		}
	}
	return { w: W, h: H, links, blocks: blocks.filter((b) => b.parts.some((p) => p.t.trim())) };
}

const draftText = (title, pages) =>
	'# ' + title + '\n\n' +
	pages
		.flatMap((p) => p.blocks.map((b) => (b.tag === 'h2' ? '## ' : '') + b.parts.map((x) => x.t).join('').replace(/\s+/g, ' ').trim()))
		.filter(Boolean)
		.join('\n\n') + '\n';

async function upload(button) {
	const box = button.closest('p');
	const say = (text) => { box.querySelector('.rw-stay-progress').textContent = text; };
	const file = box.querySelector('[data-stay-file]').files[0];
	const id = button.dataset.stayUpload;
	const titleField = app.querySelector('[data-stay-title]');
	const title = id ? button.closest('details').querySelector('[name="doc_title"]').value : titleField.value.trim();
	if (!file) return say('Choose a PDF first.');
	if (!id && !title) return say('Give the document a name first.');
	if (file.type !== 'application/pdf') return say('That file is not a PDF.');
	if (Number(cfg.max) && file.size > Number(cfg.max)) {
		return say('That PDF is bigger than this site accepts (' + Math.round(Number(cfg.max) / 1048576) + 'MB). Save a smaller copy and try again.');
	}
	const buttons = app.querySelectorAll('[data-stay-upload]');
	buttons.forEach((b) => { b.disabled = true; });
	const leaving = (event) => { event.preventDefault(); event.returnValue = ''; };
	window.addEventListener('beforeunload', leaving);
	try {
		say('Opening the PDF…');
		if (!pdfjs) {
			pdfjs = await import(cfg.pdfjs);
			pdfjs.GlobalWorkerOptions.workerSrc = cfg.worker;
		}
		const pdf = await pdfjs.getDocument({ data: await file.arrayBuffer(), isEvalSupported: false, wasmUrl: cfg.wasm }).promise;
		if (pdf.numPages > Number(cfg.maxPages)) throw new Error('That PDF has more than ' + cfg.maxPages + ' pages.');
		const { token } = await post('restwell_stay_doc_begin', id ? { id } : { title });
		const pages = [];
		for (let n = 1; n <= pdf.numPages; n++) {
			say('Preparing page ' + n + ' of ' + pdf.numPages + '…');
			const page = await pdf.getPage(n);
			await post('restwell_stay_doc_page', { token, n, kind: 'p', file: [await picture(page, 1400, 0.82), 'p.jpg'] });
			await post('restwell_stay_doc_page', { token, n, kind: 'h', file: [await picture(page, 2600, 0.8), 'h.jpg'] });
			pages.push(await words(page));
			page.cleanup();
		}
		say('Finishing…');
		await post('restwell_stay_doc_finish', { token, pages: pdf.numPages, meta: JSON.stringify({ pages }), draft: draftText(title, pages), pdf: [file, 'doc.pdf'] });
		say('Done. ' + pdf.numPages + ' pages are live. Reloading…');
		window.removeEventListener('beforeunload', leaving);
		window.location.hash = 'rw-stay-docs';
		window.location.reload();
	} catch (error) {
		window.removeEventListener('beforeunload', leaving);
		say((error && error.message ? error.message : 'Something went wrong.') + ' Guests still see the previous version.');
		buttons.forEach((b) => { b.disabled = false; });
	}
}

if (app) {
	app.addEventListener('click', (event) => {
		const button = event.target.closest('[data-stay-upload]');
		if (button) upload(button);
	});
}
