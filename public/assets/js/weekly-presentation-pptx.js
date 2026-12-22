/**
 * Weekly Engineering Presentation - PT BAS WCO Theme PPTX Exporter
 * Exports Cover, Section Divider, and Content slides (KPIs, Charts, Tables, Insights, Action Plans)
 * into a 16:9 PowerPoint (.pptx) matching Presentation WCO 2026 styling.
 */
(function (window) {
    'use strict';

    const THEME = {
        crimson: '8B0D0D',
        crimsonBright: 'C81E1E',
        crimsonSoft: 'FEF2F2',
        crimsonBorder: 'FECACA',
        slateDark: '0F172A',
        slateBody: '334155',
        slateMuted: '64748B',
        surface: 'F8FAFC',
        border: 'E2E8F0',
        white: 'FFFFFF',
        green: '15803D',
        greenSoft: 'ECFDF5',
        greenBorder: 'A7F3D0',
        amber: 'B45309',
        amberSoft: 'FFFBEB'
    };

    function layoutWidgetsIntoRows(widgets) {
        const rows = [];
        let currentRow = [];
        let acc = 0;

        (widgets || []).forEach((w) => {
            const cols = Math.min(12, Math.max(4, Number(w.cols) || 6));
            if (acc + cols > 12 && currentRow.length) {
                rows.push(currentRow);
                currentRow = [];
                acc = 0;
            }
            currentRow.push({ widget: w, cols });
            acc += cols;
        });

        if (currentRow.length) rows.push(currentRow);
        return rows;
    }

    function addSlideHeaderFooter(slide, pptx, slideObj, idx, total, periodLabel) {
        // Top crimson accent bar
        slide.addShape(pptx.ShapeType.rect, {
            x: 0, y: 0, w: 13.333, h: 0.1,
            fill: { color: THEME.crimson },
            line: { color: THEME.crimson, pt: 0 }
        });

        // Kicker
        slide.addText((slideObj.kicker || 'WEEKLY ENGINEERING').toUpperCase(), {
            x: 0.55, y: 0.22, w: 10.5, h: 0.24,
            fontSize: 9.5, bold: true, color: THEME.crimson,
            fontFace: 'Segoe UI'
        });

        // Main Title
        slide.addText(slideObj.title || 'Slide Presentasi', {
            x: 0.55, y: 0.46, w: 11.8, h: 0.44,
            fontSize: 21, bold: true, color: THEME.slateDark,
            fontFace: 'Segoe UI'
        });

        // Subtitle
        slide.addText(slideObj.subtitle || ('Periode: ' + (periodLabel || '')), {
            x: 0.55, y: 0.90, w: 11.8, h: 0.28,
            fontSize: 10.5, color: THEME.slateMuted,
            fontFace: 'Segoe UI'
        });

        // Footer divider
        slide.addShape(pptx.ShapeType.line, {
            x: 0.55, y: 7.05, w: 12.23, h: 0,
            line: { color: THEME.border, pt: 0.75 }
        });

        // Footer left
        slide.addText('PT BUMI ALAM SEGAR | WEEKLY ENGINEERING PRESENTATION', {
            x: 0.55, y: 7.12, w: 8.5, h: 0.25,
            fontSize: 8.5, color: THEME.slateMuted, fontFace: 'Segoe UI'
        });

        // Footer right
        slide.addText(`${slideObj.footerTag || 'Engineering'}  |  ${idx + 1} / ${total}`, {
            x: 9.2, y: 7.12, w: 3.58, h: 0.25,
            fontSize: 8.5, color: THEME.slateMuted, align: 'right', fontFace: 'Segoe UI'
        });
    }

    function addCoverSlide(pptx, slideObj, periodLabel, logoUrl) {
        const slide = pptx.addSlide();
        slide.background = { color: THEME.white };

        // Right crimson geometric panel
        slide.addShape(pptx.ShapeType.rect, {
            x: 8.4, y: 0, w: 4.933, h: 7.5,
            fill: { color: THEME.crimson },
            line: { color: THEME.crimson, pt: 0 }
        });

        // Diagonal accent strip
        slide.addShape(pptx.ShapeType.rect, {
            x: 8.15, y: 0, w: 0.25, h: 7.5,
            fill: { color: THEME.crimsonBright },
            line: { color: THEME.crimsonBright, pt: 0 }
        });

        // Brand text top-left
        slide.addText('BAS  |  PT. Bumi Alam Segar', {
            x: 0.7, y: 0.55, w: 6.5, h: 0.4,
            fontSize: 14, bold: true, color: THEME.slateDark, fontFace: 'Segoe UI'
        });

        // Period badge on right crimson panel
        slide.addText('WEEKLY REPORT', {
            x: 8.9, y: 2.6, w: 3.9, h: 0.35,
            fontSize: 11, bold: true, color: 'FCA5A5', fontFace: 'Segoe UI'
        });
        slide.addText(periodLabel || 'Engineering Weekly', {
            x: 8.9, y: 3.05, w: 3.9, h: 0.9,
            fontSize: 20, bold: true, color: THEME.white, fontFace: 'Segoe UI'
        });
        slide.addText('Utility  •  Maintenance  •  WWTP', {
            x: 8.9, y: 4.05, w: 3.9, h: 0.4,
            fontSize: 11, color: 'FEE2E2', fontFace: 'Segoe UI'
        });

        // Cover main title
        const titleLines = (slideObj.title || 'WEEKLY ENGINEERING\nPERFORMANCE REPORT').split('\n');
        slide.addText(titleLines[0] || 'WEEKLY ENGINEERING', {
            x: 0.7, y: 2.15, w: 7.1, h: 0.85,
            fontSize: 34, bold: true, color: THEME.slateDark, fontFace: 'Segoe UI'
        });
        if (titleLines[1]) {
            slide.addText(titleLines[1], {
                x: 0.7, y: 2.95, w: 7.1, h: 0.85,
                fontSize: 34, bold: true, color: THEME.crimson, fontFace: 'Segoe UI'
            });
        }

        // Subtitle & presenter
        slide.addText(slideObj.subtitle || 'ENGINEERING DEPARTMENT', {
            x: 0.7, y: 4.65, w: 7.1, h: 0.35,
            fontSize: 12, bold: true, color: THEME.slateDark, fontFace: 'Segoe UI'
        });
        slide.addText('PRESENTED BY: ' + (slideObj.presenter || 'PT BUMI ALAM SEGAR'), {
            x: 0.7, y: 5.02, w: 7.1, h: 0.35,
            fontSize: 11, color: THEME.slateMuted, fontFace: 'Segoe UI'
        });
    }

    function addDividerSlide(pptx, slideObj, periodLabel) {
        const slide = pptx.addSlide();
        slide.background = { color: THEME.crimson };

        // Left bright accent bar
        slide.addShape(pptx.ShapeType.rect, {
            x: 0, y: 0, w: 0.28, h: 7.5,
            fill: { color: THEME.crimsonBright },
            line: { color: THEME.crimsonBright, pt: 0 }
        });

        // White pill badge
        slide.addShape(pptx.ShapeType.roundRect, {
            x: 0.95, y: 2.05, w: 1.85, h: 0.42,
            fill: { color: THEME.white },
            rectRadius: 0.08
        });
        slide.addText((slideObj.kicker || 'BAGIAN 01').toUpperCase(), {
            x: 0.95, y: 2.05, w: 1.85, h: 0.42,
            fontSize: 11, bold: true, color: THEME.crimson, align: 'center', valign: 'middle',
            fontFace: 'Segoe UI'
        });

        // Large white title
        slide.addText((slideObj.title || 'BAGIAN PRESENTASI').toUpperCase(), {
            x: 0.95, y: 2.7, w: 11.2, h: 1.15,
            fontSize: 36, bold: true, color: THEME.white, fontFace: 'Segoe UI'
        });

        // White underline bar
        slide.addShape(pptx.ShapeType.rect, {
            x: 0.95, y: 3.95, w: 1.35, h: 0.06,
            fill: { color: THEME.white },
            line: { color: THEME.white, pt: 0 }
        });

        // Subtitle
        slide.addText(slideObj.subtitle || '', {
            x: 0.95, y: 4.25, w: 10.5, h: 0.85,
            fontSize: 14, color: 'FEE2E2', fontFace: 'Segoe UI'
        });

        // Bottom label
        slide.addText('WEEKLY ENGINEERING PRESENTATION (' + (periodLabel || '') + ')  |  PT BUMI ALAM SEGAR', {
            x: 0.95, y: 6.75, w: 11.2, h: 0.3,
            fontSize: 9.5, color: 'FCA5A5', fontFace: 'Segoe UI'
        });
    }

    async function exportDeckToPptx(deckState, renderSlideForCapture) {
        if (typeof window.PptxGenJS === 'undefined') {
            throw new Error('Library PptxGenJS belum termuat. Periksa koneksi internet atau file lokal.');
        }

        const pptx = new window.PptxGenJS();
        pptx.layout = 'LAYOUT_WIDE'; // 13.333 x 7.5 in
        pptx.author = 'PT Bumi Alam Segar - Engineering';
        pptx.title = deckState.deckTitle || 'Presentasi Weekly Engineering';

        const slides = deckState.slides || [];
        const periodLabel = deckState.periodLabel || '';

        for (let i = 0; i < slides.length; i++) {
            const s = slides[i];
            if (s.layout === 'cover') {
                addCoverSlide(pptx, s, periodLabel);
                continue;
            }
            if (s.layout === 'divider') {
                addDividerSlide(pptx, s, periodLabel);
                continue;
            }

            // Ensure slide widgets are rendered so chart PNGs and payloads are fresh
            if (typeof renderSlideForCapture === 'function') {
                await renderSlideForCapture(i);
            }

            const slide = pptx.addSlide();
            slide.background = { color: THEME.white };
            addSlideHeaderFooter(slide, pptx, s, i, slides.length, periodLabel);

            const rows = layoutWidgetsIntoRows(s.widgets || []);
            if (!rows.length) {
                slide.addText('Slide ini belum memiliki widget data.', {
                    x: 0.55, y: 3.2, w: 12.23, h: 0.5,
                    fontSize: 13, color: THEME.slateMuted, align: 'center', fontFace: 'Segoe UI'
                });
                continue;
            }

            const startY = 1.32;
            const totalAvailH = 5.55;
            const rowGap = 0.16;
            const colGap = 0.18;
            const contentX = 0.55;
            const contentW = 12.23;

            // Calculate proportional row heights (KPI rows take less height than chart rows)
            const weights = rows.map((row) => {
                const isAllKpi = row.every((r) => {
                    const p = window.WPWidgets.renderedPayloads[r.widget.id];
                    return (p && p.kind === 'kpi') || r.widget.height === 'compact';
                });
                return isAllKpi ? 1.0 : 2.15;
            });
            const sumWeights = weights.reduce((a, b) => a + b, 0) || 1;
            const usableH = totalAvailH - rowGap * (rows.length - 1);

            let cursorY = startY;
            for (let rIdx = 0; rIdx < rows.length; rIdx++) {
                const row = rows[rIdx];
                const rowH = Math.max(1.1, (weights[rIdx] / sumWeights) * usableH);
                const totalCols = row.reduce((a, b) => a + b.cols, 0) || 12;
                let cursorX = contentX;

                for (let cIdx = 0; cIdx < row.length; cIdx++) {
                    const cell = row[cIdx];
                    const w = cell.widget;
                    const boxW = ((cell.cols / totalCols) * (contentW - colGap * (row.length - 1)));
                    const payload = window.WPWidgets.renderedPayloads[w.id];

                    // Widget container card
                    slide.addShape(pptx.ShapeType.roundRect, {
                        x: cursorX, y: cursorY, w: boxW, h: rowH,
                        fill: { color: THEME.white },
                        line: { color: THEME.border, pt: 0.85 },
                        rectRadius: 0.08
                    });

                    // Widget header
                    slide.addText(w.title || 'Widget', {
                        x: cursorX + 0.14, y: cursorY + 0.08, w: boxW - 0.28, h: 0.28,
                        fontSize: 10.5, bold: true, color: THEME.slateDark, fontFace: 'Segoe UI'
                    });

                    const innerX = cursorX + 0.14;
                    const innerY = cursorY + 0.38;
                    const innerW = boxW - 0.28;
                    const innerH = rowH - 0.48;

                    if (payload && payload.kind === 'kpi' && payload.items && payload.items.length) {
                        const items = payload.items;
                        const kpiCols = items.length >= 6 ? 3 : items.length;
                        const kpiRows = Math.ceil(items.length / kpiCols);
                        const gap = 0.1;
                        const kw = (innerW - gap * (kpiCols - 1)) / kpiCols;
                        const kh = (innerH - gap * (kpiRows - 1)) / kpiRows;

                        items.forEach((it, kIdx) => {
                            const kr = Math.floor(kIdx / kpiCols);
                            const kc = kIdx % kpiCols;
                            const kx = innerX + kc * (kw + gap);
                            const ky = innerY + kr * (kh + gap);

                            const isCrimson = it.tone === 'crimson';
                            const fill = isCrimson ? THEME.crimson : it.tone === 'ok' ? THEME.greenSoft : it.tone === 'danger' ? THEME.crimsonSoft : THEME.surface;
                            const border = isCrimson ? THEME.crimson : it.tone === 'ok' ? THEME.greenBorder : it.tone === 'danger' ? THEME.crimsonBorder : THEME.border;
                            const valColor = isCrimson ? THEME.white : it.tone === 'ok' ? THEME.green : it.tone === 'danger' ? THEME.crimson : THEME.slateDark;
                            const lblColor = isCrimson ? 'FEE2E2' : THEME.slateMuted;

                            slide.addShape(pptx.ShapeType.roundRect, {
                                x: kx, y: ky, w: kw, h: kh,
                                fill: { color: fill },
                                line: { color: border, pt: 0.75 },
                                rectRadius: 0.06
                            });
                            slide.addText((it.label || '').toUpperCase(), {
                                x: kx + 0.1, y: ky + 0.07, w: kw - 0.2, h: 0.2,
                                fontSize: 7.5, bold: true, color: lblColor, fontFace: 'Segoe UI'
                            });
                            slide.addText(String(it.value || '-'), {
                                x: kx + 0.1, y: ky + 0.28, w: kw - 0.2, h: 0.36,
                                fontSize: 15, bold: true, color: valColor, fontFace: 'Segoe UI'
                            });
                            if (it.sub) {
                                slide.addText(String(it.sub), {
                                    x: kx + 0.1, y: ky + kh - 0.24, w: kw - 0.2, h: 0.2,
                                    fontSize: 7.2, color: lblColor, fontFace: 'Segoe UI'
                                });
                            }
                        });
                    } else if (payload && payload.kind === 'chart') {
                        const png = await window.WPWidgets.captureChartPng(w.id);
                        if (png) {
                            slide.addImage({
                                data: png,
                                x: innerX, y: innerY, w: innerW, h: innerH,
                                sizing: { type: 'contain', w: innerW, h: innerH }
                            });
                        } else {
                            slide.addText('Grafik tidak tersedia untuk periode ini.', {
                                x: innerX, y: innerY + innerH / 2 - 0.15, w: innerW, h: 0.3,
                                fontSize: 9.5, color: THEME.slateMuted, align: 'center', fontFace: 'Segoe UI'
                            });
                        }
                    } else if (payload && payload.kind === 'table' && payload.headers) {
                        const tblRows = [];
                        tblRows.push(payload.headers.map((h) => ({
                            text: h.label,
                            options: { bold: true, color: THEME.white, fill: { color: THEME.slateDark }, fontSize: 8.5, align: h.align || 'left' }
                        })));
                        (payload.rows || []).slice(0, 7).forEach((r, idxRow) => {
                            tblRows.push(r.map((cell, ci) => ({
                                text: typeof cell === 'object' ? String(cell.text || '') : String(cell || ''),
                                options: {
                                    color: THEME.slateBody,
                                    fill: { color: idxRow % 2 === 0 ? THEME.white : THEME.surface },
                                    fontSize: 8.2,
                                    align: (payload.headers[ci] && payload.headers[ci].align) || 'left'
                                }
                            })));
                        });
                        slide.addTable(tblRows, {
                            x: innerX, y: innerY, w: innerW,
                            border: { type: 'solid', color: THEME.border, pt: 0.5 },
                            fontFace: 'Segoe UI',
                            rowH: Math.min(0.32, innerH / Math.max(2, tblRows.length))
                        });
                    } else if (payload && payload.kind === 'insight') {
                        const lines = (payload.bullets || []).map((b) => ({ text: b, options: { bullet: true, breakLine: true } }));
                        if (lines.length) {
                            slide.addText(lines, {
                                x: innerX, y: innerY, w: innerW, h: innerH,
                                fontSize: 10, color: THEME.slateBody, valign: 'top', fontFace: 'Segoe UI'
                            });
                        }
                    } else if (payload && payload.kind === 'action_plan' && payload.items) {
                        const list = payload.items.slice(0, 4);
                        const itemH = Math.min(0.75, (innerH - 0.08 * (list.length - 1)) / Math.max(1, list.length));
                        list.forEach((it, aIdx) => {
                            const ay = innerY + aIdx * (itemH + 0.08);
                            slide.addShape(pptx.ShapeType.roundRect, {
                                x: innerX, y: ay, w: 0.36, h: 0.36,
                                fill: { color: THEME.crimson }, rectRadius: 0.06
                            });
                            slide.addText(String(aIdx + 1).padStart(2, '0'), {
                                x: innerX, y: ay, w: 0.36, h: 0.36,
                                fontSize: 9.5, bold: true, color: THEME.white, align: 'center', valign: 'middle', fontFace: 'Segoe UI'
                            });
                            slide.addText(it.title || '', {
                                x: innerX + 0.46, y: ay, w: innerW - 1.5, h: 0.22,
                                fontSize: 9.5, bold: true, color: THEME.slateDark, fontFace: 'Segoe UI'
                            });
                            slide.addText(it.desc || '', {
                                x: innerX + 0.46, y: ay + 0.22, w: innerW - 0.5, h: Math.max(0.24, itemH - 0.22),
                                fontSize: 8.2, color: THEME.slateMuted, fontFace: 'Segoe UI'
                            });
                        });
                    } else if (payload && payload.kind === 'photo' && payload.photos && payload.photos.length) {
                        const list = payload.photos.slice(0, 4);
                        const pCols = list.length <= 1 ? 1 : 2;
                        const pRows = Math.ceil(list.length / pCols);
                        const pGap = 0.12;
                        const pw = (innerW - pGap * (pCols - 1)) / pCols;
                        const ph = (innerH - pGap * (pRows - 1)) / pRows;

                        list.forEach((p, pIdx) => {
                            const pr = Math.floor(pIdx / pCols);
                            const pc = pIdx % pCols;
                            const px = innerX + pc * (pw + pGap);
                            const py = innerY + pr * (ph + pGap);
                            const imgH = Math.max(0.6, ph - 0.28);

                            if (p.url) {
                                slide.addImage({
                                    path: p.url,
                                    x: px, y: py, w: pw, h: imgH,
                                    sizing: { type: 'contain', w: pw, h: imgH }
                                });
                            }
                            if (p.caption) {
                                slide.addText(String(p.caption), {
                                    x: px, y: py + imgH + 0.03, w: pw, h: 0.24,
                                    fontSize: 8.2, bold: true, color: THEME.slateBody, align: 'center', fontFace: 'Segoe UI'
                                });
                            }
                        });
                    }

                    cursorX += boxW + colGap;
                }

                cursorY += rowH + rowGap;
            }
        }

        const safeName = (deckState.deckTitle || 'Presentasi_Weekly_Engineering')
            .replace(/[^a-zA-Z0-9_-]+/g, '_');
        await pptx.writeFile({ fileName: `${safeName}.pptx` });
    }

    window.WPPptxExporter = {
        exportDeckToPptx
    };
})(window);
