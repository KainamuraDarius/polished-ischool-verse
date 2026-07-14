(function () {
    var strokeTools = ['pen', 'pencil', 'highlighter'];
    var shapeTools = ['circle', 'rectangle', 'line', 'arrow'];
    var stampTools = ['tick', 'cross', 'underline'];
    var textTools = ['text', 'comment', 'equation', 'question', 'signature', 'score'];
    var shapeLabels = {
        circle: 'Circle',
        rectangle: 'Rectangle',
        line: 'Line',
        arrow: 'Arrow'
    };

    function parseState(value) {
        try {
            var parsed = JSON.parse(value || '{}');
            if (parsed && Array.isArray(parsed.items)) {
                return parsed;
            }
        } catch (error) {
            return { items: [] };
        }
        return { items: [] };
    }

    function clamp(value, min, max) {
        return Math.max(min, Math.min(max, value));
    }

    function isTool(list, tool) {
        return list.indexOf(tool) !== -1;
    }

    function createToolbarButton(tool, label) {
        var button = document.createElement('button');
        button.type = 'button';
        button.dataset.tool = tool;
        button.textContent = label;
        button.title = label;
        button.className = 'annotation-tool-added';
        return button;
    }

    function createActionButton(action, label) {
        var button = document.createElement('button');
        button.type = 'button';
        button.dataset.action = action;
        button.textContent = label;
        button.title = label;
        return button;
    }

    function createToolMenu(name, label, tools) {
        var menu = document.createElement('div');
        var trigger = document.createElement('button');
        var panel = document.createElement('div');

        menu.className = 'annotation-tool-menu';
        menu.dataset.toolMenu = name;
        trigger.type = 'button';
        trigger.className = 'annotation-tool-menu-trigger';
        trigger.dataset.toolMenuTrigger = name;
        trigger.textContent = label;
        trigger.setAttribute('aria-haspopup', 'true');
        trigger.setAttribute('aria-expanded', 'false');

        panel.className = 'annotation-tool-menu-panel';
        panel.dataset.toolMenuPanel = name;

        tools.forEach(function (item) {
            var button = createToolbarButton(item.tool, item.label);
            button.classList.add('annotation-tool-menu-option');
            panel.appendChild(button);
        });

        menu.appendChild(trigger);
        menu.appendChild(panel);
        return menu;
    }

    function closeToolMenus(toolbar, exceptMenu) {
        toolbar.querySelectorAll('[data-tool-menu]').forEach(function (menu) {
            if (exceptMenu && menu === exceptMenu) {
                return;
            }

            menu.classList.remove('is-open');
            var trigger = menu.querySelector('[data-tool-menu-trigger]');
            if (trigger) {
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    function enhanceToolbar(root, readonly) {
        var toolbar = root.querySelector(':scope > .annotation-toolbar');
        var frameHead = root.querySelector(':scope > .annotation-frame-head');

        if (!toolbar || toolbar.dataset.enhanced === 'true') {
            return {
                colorInput: toolbar ? toolbar.querySelector('[data-color]') : null,
                sizeInput: toolbar ? toolbar.querySelector('[data-size]') : null,
                status: toolbar ? toolbar.querySelector('[data-annotation-status]') : null
            };
        }

        toolbar.dataset.enhanced = 'true';
        toolbar.classList.add('annotation-toolbar-pro');

        var colorInput = toolbar.querySelector('[data-color]');
        var insertBefore = colorInput || toolbar.querySelector('[data-action]') || null;
        var shapeMenu = createToolMenu('shapes', 'Shapes', shapeTools.map(function (shape) {
            return { tool: shape, label: shapeLabels[shape] || shape };
        }));

        shapeTools.forEach(function (shape) {
            var existing = toolbar.querySelector(':scope > [data-tool="' + shape + '"]');
            if (existing) {
                existing.remove();
            }
        });

        if (!toolbar.querySelector('[data-tool="select"]')) {
            toolbar.insertBefore(createToolbarButton('select', 'Select'), toolbar.firstChild);
        }

        if (!toolbar.querySelector('[data-tool="pan"]')) {
            toolbar.insertBefore(createToolbarButton('pan', 'Pan'), toolbar.querySelector('[data-tool="select"]') ? toolbar.querySelector('[data-tool="select"]').nextSibling : toolbar.firstChild);
        }

        toolbar.insertBefore(shapeMenu, insertBefore);

        if (!toolbar.querySelector('[data-tool="media"]')) {
            toolbar.insertBefore(createToolbarButton('media', 'Add media'), insertBefore);
        }

        if (!toolbar.querySelector('[data-tool="equation"]')) {
            toolbar.insertBefore(createToolbarButton('equation', 'Equation'), insertBefore);
        }

        if (!toolbar.querySelector('[data-tool="question"]')) {
            toolbar.insertBefore(createToolbarButton('question', 'Question'), insertBefore);
        }

        if (!toolbar.querySelector('[data-tool="signature"]')) {
            toolbar.insertBefore(createToolbarButton('signature', 'Signature'), insertBefore);
        }

        if (!toolbar.querySelector('[data-tool="comment"]')) {
            toolbar.insertBefore(createToolbarButton('comment', 'Comment'), insertBefore);
        }

        if (!readonly && root.closest('.marking-card, .exam-mark-card')) {
            if (!toolbar.querySelector('[data-tool="underline"]')) {
                toolbar.insertBefore(createToolbarButton('underline', 'Underline'), insertBefore);
            }

            if (!toolbar.querySelector('[data-tool="score"]')) {
                toolbar.insertBefore(createToolbarButton('score', 'Score box'), insertBefore);
            }
        }

        if (!toolbar.querySelector('[data-size]')) {
            var sizeLabel = document.createElement('label');
            var sizeText = document.createElement('span');
            var sizeInput = document.createElement('input');

            sizeLabel.className = 'annotation-size-control';
            sizeText.textContent = 'Size';
            sizeInput.type = 'range';
            sizeInput.min = '1';
            sizeInput.max = '18';
            sizeInput.value = '4';
            sizeInput.dataset.size = 'true';

            sizeLabel.appendChild(sizeText);
            sizeLabel.appendChild(sizeInput);
            toolbar.insertBefore(sizeLabel, colorInput ? colorInput.nextSibling : null);
        }

        if (!toolbar.querySelector('[data-action="clear"]') && !readonly) {
            toolbar.appendChild(createActionButton('clear', 'Clear'));
        }

        var status = document.createElement('span');
        status.className = 'annotation-save-state';
        status.dataset.annotationStatus = 'true';
        status.textContent = readonly ? 'Read only' : 'Ready';
        toolbar.appendChild(status);

        if (!readonly && root.closest('.marking-card, .exam-mark-card')) {
            var quick = document.createElement('div');
            quick.className = 'annotation-quick-comments';
            quick.setAttribute('aria-label', 'Quick marking comments');

            ['Good', 'Explain more', 'Check spelling', 'Correct', 'Show working'].forEach(function (label) {
                var button = document.createElement('button');
                button.type = 'button';
                button.dataset.quickComment = label;
                button.textContent = label;
                quick.appendChild(button);
            });

            if (frameHead) {
                frameHead.appendChild(quick);
            } else {
                toolbar.parentNode.insertBefore(quick, toolbar.nextSibling);
            }
        }

        return {
            colorInput: toolbar.querySelector('[data-color]'),
            sizeInput: toolbar.querySelector('[data-size]'),
            status: status
        };
    }

    function setupWorkspace(root) {
        var surface = root.querySelector(':scope > .annotation-surface');
        var canvas = surface ? surface.querySelector(':scope > canvas') : root.querySelector('canvas');
        var hidden = surface ? surface.querySelector(':scope > input[type="hidden"]') : root.querySelector('input[type="hidden"]');
        var readonly = root.dataset.readonly === 'true';
        var enhanced = enhanceToolbar(root, readonly);
        var colorInput = enhanced.colorInput;
        var sizeInput = enhanced.sizeInput;
        var status = enhanced.status;
        var state = parseState(hidden ? hidden.value : '{}');
        var redoStack = [];
        var tool = root.querySelector('[data-tool]') ? root.querySelector('[data-tool]').dataset.tool : 'pen';
        var drawing = false;
        var activeStroke = null;
        var activeShape = null;
        var selectedIndex = -1;
        var movingSelection = false;
        var resizingSelection = false;
        var lastMovePoint = null;
        var resizeStartBounds = null;
        var resizeStartItem = null;
        var pendingMediaPoint = null;
        var mediaInput = null;
        var imageCache = {};
        var statusTimer = null;
        var scrollableSurface = surface && surface.dataset.markingScroll === 'true';
        var panningSurface = false;
        var panStartClient = null;
        var panStartScroll = null;

        if (!canvas) {
            return;
        }

        var context = canvas.getContext('2d');

        function setStatus(message, soft) {
            if (!status) {
                return;
            }

            window.clearTimeout(statusTimer);
            status.textContent = message;
            status.classList.toggle('is-soft', !!soft);

            if (!soft && !readonly) {
                statusTimer = window.setTimeout(function () {
                    status.textContent = 'Ready to save';
                    status.classList.add('is-soft');
                }, 1600);
            }
        }

        function currentColor() {
            return colorInput ? colorInput.value : '#1165ee';
        }

        function currentWidth() {
            return clamp(parseInt(sizeInput ? sizeInput.value : '4', 10) || 4, 1, 18);
        }

        function currentFontSize() {
            return clamp(14 + currentWidth() * 2, 16, 42);
        }

        function emitHiddenChange() {
            if (!hidden) {
                return;
            }

            hidden.dispatchEvent(new Event('input', { bubbles: true }));
            hidden.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function save(message) {
            if (hidden) {
                hidden.value = JSON.stringify(state);
                emitHiddenChange();
            }

            if (message) {
                setStatus(message, false);
            }
        }

        function syncCanvasSize() {
            if (scrollableSurface) {
                canvas.style.height = Math.max(surface.scrollHeight, surface.clientHeight) + 'px';
                canvas.style.width = Math.max(surface.scrollWidth, surface.clientWidth) + 'px';
            }

            var rect = canvas.getBoundingClientRect();
            var ratio = window.devicePixelRatio || 1;
            var width = Math.max(1, Math.floor(rect.width * ratio));
            var height = Math.max(1, Math.floor(rect.height * ratio));

            if (canvas.width !== width || canvas.height !== height) {
                canvas.width = width;
                canvas.height = height;
            }

            context.setTransform(ratio, 0, 0, ratio, 0, 0);
            draw();
        }

        function pointFromEvent(event) {
            var rect = canvas.getBoundingClientRect();
            return {
                x: clamp((event.clientX - rect.left) / rect.width, 0, 1),
                y: clamp((event.clientY - rect.top) / rect.height, 0, 1)
            };
        }

        function denormalize(point) {
            var rect = canvas.getBoundingClientRect();
            return {
                x: (point.x || 0) * rect.width,
                y: (point.y || 0) * rect.height
            };
        }

        function normalizeRect(rect) {
            return {
                x: Math.min(rect.x, rect.x2),
                y: Math.min(rect.y, rect.y2),
                x2: Math.max(rect.x, rect.x2),
                y2: Math.max(rect.y, rect.y2)
            };
        }

        function boundsForItem(item) {
            var padding = 0.018;
            var rect = canvas.getBoundingClientRect();
            var widthBase = Math.max(1, rect.width);
            var heightBase = Math.max(1, rect.height);

            if (item.type === 'stroke' && Array.isArray(item.points) && item.points.length > 0) {
                return item.points.reduce(function (bounds, point) {
                    return {
                        x: Math.min(bounds.x, point.x),
                        y: Math.min(bounds.y, point.y),
                        x2: Math.max(bounds.x2, point.x),
                        y2: Math.max(bounds.y2, point.y)
                    };
                }, {
                    x: item.points[0].x,
                    y: item.points[0].y,
                    x2: item.points[0].x,
                    y2: item.points[0].y
                });
            }

            if (item.type === 'shape') {
                return normalizeRect({
                    x: item.x || 0,
                    y: item.y || 0,
                    x2: item.x2 || item.x || 0,
                    y2: item.y2 || item.y || 0
                });
            }

            if (item.type === 'image') {
                return {
                    x: item.x || 0,
                    y: item.y || 0,
                    x2: (item.x || 0) + (item.w || 0.28),
                    y2: (item.y || 0) + (item.h || 0.2)
                };
            }

            if (item.type === 'mark') {
                var fontSize = item.fontSize || 18;
                var text = String(item.text || '');
                var lineCount = Math.max(1, text.split('\n').length);
                var estimatedTextWidth = clamp((Math.max(48, text.length * fontSize * 0.58 + 28)) / widthBase, 0.08, 0.42);
                var estimatedTextHeight = clamp((lineCount * fontSize * 1.45 + 24) / heightBase, 0.06, 0.28);
                var stampSize = clamp((item.size || 34) / widthBase, 0.045, 0.18);
                var width = item.tool === 'question' || item.tool === 'comment' || item.tool === 'equation' || item.tool === 'text' || item.tool === 'signature'
                    ? estimatedTextWidth
                    : stampSize;
                var height = item.tool === 'question' || item.tool === 'comment' || item.tool === 'equation' || item.tool === 'text' || item.tool === 'signature'
                    ? estimatedTextHeight
                    : stampSize;

                return {
                    x: clamp((item.x || 0) - padding, 0, 1),
                    y: clamp((item.y || 0) - padding, 0, 1),
                    x2: clamp((item.x || 0) + width, 0, 1),
                    y2: clamp((item.y || 0) + height, 0, 1)
                };
            }

            return { x: 0, y: 0, x2: 0, y2: 0 };
        }

        function pointInBounds(point, bounds) {
            var padding = 0.018;
            return point.x >= bounds.x - padding
                && point.x <= bounds.x2 + padding
                && point.y >= bounds.y - padding
                && point.y <= bounds.y2 + padding;
        }

        function hitTest(point) {
            var index = state.items.length - 1;

            for (; index >= 0; index -= 1) {
                if (pointInBounds(point, boundsForItem(state.items[index]))) {
                    return index;
                }
            }

            return -1;
        }

        function selectionHandleBounds(bounds) {
            var handle = 0.03;
            return {
                x: clamp(bounds.x2 - handle, 0, 1),
                y: clamp(bounds.y2 - handle, 0, 1),
                x2: clamp(bounds.x2 + handle, 0, 1),
                y2: clamp(bounds.y2 + handle, 0, 1)
            };
        }

        function hitResizeHandle(point) {
            if (selectedIndex < 0 || !state.items[selectedIndex]) {
                return false;
            }

            return pointInBounds(point, selectionHandleBounds(boundsForItem(state.items[selectedIndex])));
        }

        function cloneItem(item) {
            return JSON.parse(JSON.stringify(item));
        }

        function moveItem(item, dx, dy) {
            if (item.type === 'stroke' && Array.isArray(item.points)) {
                item.points = item.points.map(function (point) {
                    return {
                        x: clamp(point.x + dx, 0, 1),
                        y: clamp(point.y + dy, 0, 1)
                    };
                });
                return;
            }

            if (item.type === 'shape') {
                item.x = clamp((item.x || 0) + dx, 0, 1);
                item.y = clamp((item.y || 0) + dy, 0, 1);
                item.x2 = clamp((item.x2 || item.x || 0) + dx, 0, 1);
                item.y2 = clamp((item.y2 || item.y || 0) + dy, 0, 1);
                return;
            }

            item.x = clamp((item.x || 0) + dx, 0, 1);
            item.y = clamp((item.y || 0) + dy, 0, 1);
        }

        function resizeItem(item, originalItem, originalBounds, point) {
            var minSize = 0.025;
            var newWidth = Math.max(minSize, point.x - originalBounds.x);
            var newHeight = Math.max(minSize, point.y - originalBounds.y);
            var originalWidth = Math.max(minSize, originalBounds.x2 - originalBounds.x);
            var originalHeight = Math.max(minSize, originalBounds.y2 - originalBounds.y);
            var scaleX = newWidth / originalWidth;
            var scaleY = newHeight / originalHeight;
            var scale = clamp(Math.max(scaleX, scaleY), 0.25, 5);

            if (item.type === 'stroke' && Array.isArray(originalItem.points)) {
                item.points = originalItem.points.map(function (strokePoint) {
                    return {
                        x: clamp(originalBounds.x + (strokePoint.x - originalBounds.x) * scaleX, 0, 1),
                        y: clamp(originalBounds.y + (strokePoint.y - originalBounds.y) * scaleY, 0, 1)
                    };
                });
                item.width = clamp((originalItem.width || strokeWidth(originalItem)) * scale, 1, 42);
                return;
            }

            if (item.type === 'shape') {
                item.x = originalBounds.x;
                item.y = originalBounds.y;
                item.x2 = clamp(originalBounds.x + newWidth, 0, 1);
                item.y2 = clamp(originalBounds.y + newHeight, 0, 1);
                item.width = clamp((originalItem.width || strokeWidth(originalItem)) * scale, 1, 42);
                return;
            }

            if (item.type === 'image') {
                item.x = originalBounds.x;
                item.y = originalBounds.y;
                item.w = clamp(newWidth, 0.04, 1 - item.x);
                item.h = clamp(newHeight, 0.04, 1 - item.y);
                return;
            }

            if (item.type === 'mark') {
                item.x = originalItem.x || item.x || originalBounds.x;
                item.y = originalItem.y || item.y || originalBounds.y;

                if (textTools.indexOf(item.tool) !== -1) {
                    item.fontSize = clamp((originalItem.fontSize || 18) * scale, 10, 72);
                    item.width = clamp((originalItem.width || 4) * scale, 1, 42);
                } else {
                    item.size = clamp((originalItem.size || 32) * scale, 12, 180);
                    item.width = clamp((originalItem.width || 4) * scale, 1, 42);
                }
            }
        }

        function distance(a, b) {
            var dx = (a.x || 0) - (b.x || 0);
            var dy = (a.y || 0) - (b.y || 0);
            return Math.sqrt(dx * dx + dy * dy);
        }

        function itemDistance(item, point) {
            if (item.type === 'mark') {
                return distance(item, point);
            }

            if (item.type === 'shape') {
                return Math.min(
                    distance({ x: item.x, y: item.y }, point),
                    distance({ x: item.x2, y: item.y2 }, point),
                    distance({ x: ((item.x || 0) + (item.x2 || 0)) / 2, y: ((item.y || 0) + (item.y2 || 0)) / 2 }, point)
                );
            }

            if (item.type === 'image') {
                return pointInBounds(point, boundsForItem(item)) ? 0 : Number.POSITIVE_INFINITY;
            }

            if (item.type === 'stroke' && Array.isArray(item.points)) {
                return item.points.reduce(function (closest, strokePoint) {
                    return Math.min(closest, distance(strokePoint, point));
                }, Number.POSITIVE_INFINITY);
            }

            return Number.POSITIVE_INFINITY;
        }

        function eraseAt(point) {
            var threshold = 0.035;
            var matchIndex = -1;
            var matchDistance = Number.POSITIVE_INFINITY;

            state.items.forEach(function (item, index) {
                var currentDistance = itemDistance(item, point);
                if (currentDistance < matchDistance) {
                    matchDistance = currentDistance;
                    matchIndex = index;
                }
            });

            if (matchIndex >= 0 && matchDistance <= threshold) {
                redoStack.push(state.items.splice(matchIndex, 1)[0]);
                save('Erased');
                draw();
            }
        }

        function strokeWidth(item) {
            if (typeof item.width === 'number') {
                return item.width;
            }
            if (item.tool === 'highlighter') {
                return 15;
            }
            if (item.tool === 'pencil') {
                return 2;
            }
            return 4;
        }

        function drawStroke(item) {
            if (!Array.isArray(item.points) || item.points.length === 0) {
                return;
            }

            context.save();
            context.lineCap = 'round';
            context.lineJoin = 'round';
            context.strokeStyle = item.color || '#1165ee';
            context.lineWidth = strokeWidth(item);
            context.globalAlpha = item.tool === 'highlighter' ? 0.35 : 1;
            context.beginPath();

            item.points.forEach(function (point, index) {
                var actual = denormalize(point);
                if (index === 0) {
                    context.moveTo(actual.x, actual.y);
                } else {
                    context.lineTo(actual.x, actual.y);
                }
            });

            context.stroke();
            context.restore();
        }

        function drawArrowHead(start, end, size) {
            var angle = Math.atan2(end.y - start.y, end.x - start.x);
            context.beginPath();
            context.moveTo(end.x, end.y);
            context.lineTo(end.x - size * Math.cos(angle - Math.PI / 6), end.y - size * Math.sin(angle - Math.PI / 6));
            context.moveTo(end.x, end.y);
            context.lineTo(end.x - size * Math.cos(angle + Math.PI / 6), end.y - size * Math.sin(angle + Math.PI / 6));
            context.stroke();
        }

        function ensureShapeSize(item) {
            if (distance({ x: item.x, y: item.y }, { x: item.x2, y: item.y2 }) > 0.012) {
                return item;
            }

            item.x2 = clamp((item.x || 0) + 0.12, 0, 1);
            item.y2 = clamp((item.y || 0) + 0.08, 0, 1);
            return item;
        }

        function drawShape(item) {
            var safeItem = ensureShapeSize(item);
            var start = denormalize({ x: safeItem.x, y: safeItem.y });
            var end = denormalize({ x: safeItem.x2, y: safeItem.y2 });
            var left = Math.min(start.x, end.x);
            var top = Math.min(start.y, end.y);
            var width = Math.abs(end.x - start.x);
            var height = Math.abs(end.y - start.y);

            context.save();
            context.strokeStyle = safeItem.color || '#1165ee';
            context.fillStyle = safeItem.color || '#1165ee';
            context.lineWidth = strokeWidth(safeItem);
            context.lineCap = 'round';
            context.lineJoin = 'round';

            if (safeItem.tool === 'rectangle') {
                context.strokeRect(left, top, width, height);
            } else if (safeItem.tool === 'line' || safeItem.tool === 'arrow') {
                context.beginPath();
                context.moveTo(start.x, start.y);
                context.lineTo(end.x, end.y);
                context.stroke();
                if (safeItem.tool === 'arrow') {
                    drawArrowHead(start, end, Math.max(12, strokeWidth(safeItem) * 3));
                }
            } else {
                context.beginPath();
                if (context.ellipse) {
                    context.ellipse(left + width / 2, top + height / 2, Math.max(8, width / 2), Math.max(8, height / 2), 0, 0, Math.PI * 2);
                } else {
                    context.arc(left + width / 2, top + height / 2, Math.max(8, Math.max(width, height) / 2), 0, Math.PI * 2);
                }
                context.stroke();
            }

            context.restore();
        }

        function drawImageItem(item) {
            if (!item.src) {
                return;
            }

            var image = imageCache[item.src];
            var start = denormalize({ x: item.x || 0, y: item.y || 0 });
            var end = denormalize({ x: (item.x || 0) + (item.w || 0.28), y: (item.y || 0) + (item.h || 0.2) });

            if (!image) {
                image = new Image();
                imageCache[item.src] = image;
                image.onload = draw;
                image.src = item.src;
                return;
            }

            if (!image.complete) {
                return;
            }

            context.save();
            context.drawImage(image, start.x, start.y, end.x - start.x, end.y - start.y);
            context.restore();
        }

        function roundedRect(x, y, width, height, radius) {
            var r = Math.min(radius, width / 2, height / 2);
            context.beginPath();
            context.moveTo(x + r, y);
            context.lineTo(x + width - r, y);
            context.quadraticCurveTo(x + width, y, x + width, y + r);
            context.lineTo(x + width, y + height - r);
            context.quadraticCurveTo(x + width, y + height, x + width - r, y + height);
            context.lineTo(x + r, y + height);
            context.quadraticCurveTo(x, y + height, x, y + height - r);
            context.lineTo(x, y + r);
            context.quadraticCurveTo(x, y, x + r, y);
        }

        function wrapLines(text, maxWidth) {
            var lines = [];
            String(text || '').split('\n').forEach(function (paragraph) {
                var words = paragraph.split(/\s+/).filter(Boolean);
                var line = '';

                words.forEach(function (word) {
                    var next = line ? line + ' ' + word : word;
                    if (line && context.measureText(next).width > maxWidth) {
                        lines.push(line);
                        line = word;
                    } else {
                        line = next;
                    }
                });

                lines.push(line || '');
            });
            return lines;
        }

        function drawMark(item) {
            var point = denormalize(item);
            var size = item.size || 28;

            context.save();
            context.strokeStyle = item.color || '#dc2626';
            context.fillStyle = item.color || '#dc2626';
            context.lineWidth = item.width || 4;
            context.lineCap = 'round';
            context.lineJoin = 'round';

            if (item.tool === 'tick') {
                context.beginPath();
                context.moveTo(point.x - size * 0.45, point.y);
                context.lineTo(point.x - size * 0.1, point.y + size * 0.35);
                context.lineTo(point.x + size * 0.5, point.y - size * 0.45);
                context.stroke();
            } else if (item.tool === 'cross') {
                context.beginPath();
                context.moveTo(point.x - size * 0.4, point.y - size * 0.4);
                context.lineTo(point.x + size * 0.4, point.y + size * 0.4);
                context.moveTo(point.x + size * 0.4, point.y - size * 0.4);
                context.lineTo(point.x - size * 0.4, point.y + size * 0.4);
                context.stroke();
            } else if (item.tool === 'underline') {
                context.beginPath();
                context.moveTo(point.x - size * 0.65, point.y + size * 0.35);
                context.lineTo(point.x + size * 1.75, point.y + size * 0.35);
                context.stroke();
            } else if (item.tool === 'circle') {
                context.beginPath();
                context.arc(point.x, point.y, size * 0.55, 0, Math.PI * 2);
                context.stroke();
            } else if (textTools.indexOf(item.tool) !== -1) {
                var fontSize = item.fontSize || 18;
                var lineHeight = Math.ceil(fontSize * 1.25);
                var maxWidth = Math.min(360, Math.max(180, canvas.getBoundingClientRect().width - point.x - 24));
                context.font = item.tool === 'signature'
                    ? '700 ' + Math.max(22, fontSize + 4) + 'px "Brush Script MT", "Segoe Script", cursive'
                    : item.tool === 'equation'
                    ? '700 ' + fontSize + 'px Georgia, "Times New Roman", serif'
                    : '700 ' + fontSize + 'px system-ui, sans-serif';
                var lines = wrapLines(item.text || '', maxWidth);

                if (item.tool === 'comment' || item.tool === 'equation' || item.tool === 'question' || item.tool === 'score') {
                    var measured = lines.reduce(function (widest, line) {
                        return Math.max(widest, context.measureText(line).width);
                    }, 0);
                    var boxWidth = Math.min(maxWidth + 24, measured + 24);
                    var boxHeight = lines.length * lineHeight + 18;
                    context.fillStyle = item.tool === 'equation'
                        ? 'rgba(255, 255, 255, 0.96)'
                        : item.tool === 'question'
                            ? 'rgba(232, 247, 255, 0.96)'
                            : item.tool === 'score'
                                ? 'rgba(232, 251, 247, 0.98)'
                                : 'rgba(255, 243, 202, 0.96)';
                    context.strokeStyle = item.tool === 'equation' || item.tool === 'question'
                        ? '#0a3a74'
                        : item.tool === 'score'
                            ? item.color || '#12818f'
                            : item.color || '#dc2626';
                    context.lineWidth = 2;
                    roundedRect(point.x - 8, point.y - fontSize - 8, boxWidth, boxHeight, 8);
                    context.fill();
                    context.stroke();
                    context.fillStyle = item.tool === 'equation' || item.tool === 'question'
                        ? item.color || '#0a3a74'
                        : item.tool === 'score'
                            ? item.color || '#12818f'
                            : item.color || '#dc2626';
                } else if (item.tool === 'signature') {
                    context.strokeStyle = item.color || '#0a3a74';
                    context.lineWidth = 1.5;
                    context.beginPath();
                    context.moveTo(point.x, point.y + lineHeight * lines.length * 0.32);
                    context.lineTo(point.x + Math.min(220, context.measureText(item.text || '').width + 16), point.y + lineHeight * lines.length * 0.32);
                    context.stroke();
                }

                lines.forEach(function (line, index) {
                    context.fillText(line, point.x, point.y + index * lineHeight);
                });
            }

            context.restore();
        }

        function drawSelection() {
            if (selectedIndex < 0 || !state.items[selectedIndex]) {
                return;
            }

            var bounds = boundsForItem(state.items[selectedIndex]);
            var start = denormalize({ x: bounds.x, y: bounds.y });
            var end = denormalize({ x: bounds.x2, y: bounds.y2 });

            context.save();
            context.setLineDash([6, 4]);
            context.strokeStyle = '#0a3a74';
            context.lineWidth = 2;
            context.strokeRect(start.x - 5, start.y - 5, Math.max(14, end.x - start.x + 10), Math.max(14, end.y - start.y + 10));
            context.setLineDash([]);
            context.fillStyle = '#ffffff';
            context.strokeStyle = '#0a3a74';
            context.lineWidth = 2;
            context.fillRect(end.x + 1, end.y + 1, 12, 12);
            context.strokeRect(end.x + 1, end.y + 1, 12, 12);
            context.beginPath();
            context.moveTo(end.x + 4, end.y + 10);
            context.lineTo(end.x + 10, end.y + 4);
            context.moveTo(end.x + 7, end.y + 12);
            context.lineTo(end.x + 12, end.y + 7);
            context.stroke();
            context.restore();
        }

        function draw() {
            var rect = canvas.getBoundingClientRect();
            context.clearRect(0, 0, rect.width, rect.height);

            state.items.forEach(function (item) {
                if (item.type === 'stroke') {
                    drawStroke(item);
                } else if (item.type === 'shape') {
                    drawShape(item);
                } else if (item.type === 'image') {
                    drawImageItem(item);
                } else if (item.type === 'mark') {
                    drawMark(item);
                }
            });

            drawSelection();
        }

        function setTool(nextTool) {
            tool = nextTool;
            root.querySelectorAll('[data-tool]').forEach(function (button) {
                button.classList.toggle('active', button.dataset.tool === tool);
            });
            root.querySelectorAll('[data-tool-menu]').forEach(function (menu) {
                var trigger = menu.querySelector('[data-tool-menu-trigger]');
                var activeOption = menu.querySelector('[data-tool].active');
                menu.classList.toggle('active', !!activeOption);
                if (trigger) {
                    trigger.classList.toggle('active', !!activeOption);
                    trigger.textContent = 'Shapes';
                }
            });
            setStatus('Tool: ' + tool.replace('-', ' '), true);
        }

        function clearPendingQuickComment() {
            delete root.dataset.pendingQuickComment;
            root.querySelectorAll('[data-quick-comment]').forEach(function (button) {
                button.classList.remove('active');
            });
        }

        function placeText(point, presetText) {
            var text = String(presetText || '').trim();

            if (text) {
                state.items.push({
                    type: 'mark',
                    tool: textTools.indexOf(tool) !== -1 ? tool : 'text',
                    color: currentColor(),
                    width: currentWidth(),
                    fontSize: currentFontSize(),
                    x: point.x,
                    y: point.y,
                    text: text
                });
                selectedIndex = state.items.length - 1;
                redoStack = [];
                clearPendingQuickComment();
                save('Text placed');
                draw();
                return;
            }

            openTextEntry(point);
        }

        function openTextEntry(point) {
            if (!surface) {
                return;
            }

            var existing = surface.querySelector('.annotation-text-entry');
            if (existing) {
                existing.remove();
            }

            var existingPalette = surface.querySelector('.annotation-equation-palette');
            if (existingPalette) {
                existingPalette.remove();
            }

            var actual = denormalize(point);
            var entry = document.createElement('textarea');
            var palette = null;
            var committed = false;
            var contentHeight = scrollableSurface ? canvas.getBoundingClientRect().height : surface.clientHeight;

            entry.className = 'annotation-text-entry';
            entry.classList.toggle('is-equation', tool === 'equation');
            entry.classList.toggle('is-signature', tool === 'signature');
            entry.classList.toggle('is-score', tool === 'score');
            entry.placeholder = tool === 'score'
                ? 'Score e.g. 8/10'
                : tool === 'comment'
                ? 'Write teacher comment'
                : tool === 'equation'
                    ? 'Type equation, e.g. x^2 + y^2 = z^2'
                    : tool === 'question'
                        ? 'Type a question or prompt'
                        : tool === 'signature'
                            ? 'Type name or signature'
                            : 'Type on the paper';
            entry.style.left = Math.min(actual.x, surface.clientWidth - 220) + 'px';
            entry.style.top = Math.min(actual.y, contentHeight - 86) + 'px';

            function removePalette() {
                if (palette) {
                    palette.remove();
                    palette = null;
                }
            }

            function commit() {
                if (committed) {
                    return;
                }

                committed = true;
                var value = entry.value.trim();
                entry.remove();
                removePalette();

                if (value) {
                    placeText(point, value);
                } else {
                    setStatus('Text cancelled', true);
                }
            }

            function cancel() {
                committed = true;
                entry.remove();
                removePalette();
                setStatus('Text cancelled', true);
            }

            entry.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    cancel();
                }

                if (event.key === 'Enter' && !event.shiftKey) {
                    event.preventDefault();
                    commit();
                }
            });
            entry.addEventListener('blur', commit);

            surface.appendChild(entry);

            if (tool === 'equation') {
                palette = document.createElement('div');
                palette.className = 'annotation-equation-palette';
                palette.style.left = entry.style.left;
                palette.style.top = Math.min(actual.y + 82, contentHeight - 44) + 'px';

                ['x^2', 'sqrt(x)', 'a/b', 'y = mx + c', 'H2O'].forEach(function (template) {
                    var button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = template;
                    button.addEventListener('mousedown', function (event) {
                        event.preventDefault();
                    });
                    button.addEventListener('click', function () {
                        var start = entry.selectionStart || entry.value.length;
                        var end = entry.selectionEnd || entry.value.length;
                        entry.value = entry.value.slice(0, start) + template + entry.value.slice(end);
                        entry.focus();
                        entry.selectionStart = entry.selectionEnd = start + template.length;
                    });
                    palette.appendChild(button);
                });

                surface.appendChild(palette);
            }

            entry.focus();
            setStatus(tool === 'equation'
                ? 'Type equation, then press Enter'
                : tool === 'signature'
                    ? 'Type signature, then press Enter'
                    : 'Type, then press Enter', true);
        }

        function ensureMediaInput() {
            if (mediaInput) {
                return mediaInput;
            }

            mediaInput = document.createElement('input');
            mediaInput.type = 'file';
            mediaInput.accept = 'image/*';
            mediaInput.className = 'annotation-media-input';

            mediaInput.addEventListener('change', function () {
                var file = mediaInput.files && mediaInput.files[0];
                var reader;

                if (!file) {
                    mediaInput.value = '';
                    return;
                }

                if (!file.type || file.type.indexOf('image/') !== 0) {
                    window.alert('Please choose an image file for on-page media.');
                    mediaInput.value = '';
                    return;
                }

                if (file.size > 5 * 1024 * 1024) {
                    window.alert('For on-page media, choose an image under 5 MB. Use attachments for larger evidence files.');
                    mediaInput.value = '';
                    return;
                }

                reader = new FileReader();
                reader.onload = function () {
                    var point = pendingMediaPoint || defaultMediaPoint();
                    pendingMediaPoint = null;
                    state.items.push({
                        type: 'image',
                        tool: 'media',
                        src: String(reader.result || ''),
                        x: point.x,
                        y: point.y,
                        w: 0.32,
                        h: 0.22,
                        name: file.name
                    });
                    selectedIndex = state.items.length - 1;
                    redoStack = [];
                    save('Media added');
                    draw();
                    mediaInput.value = '';
                };
                reader.onerror = function () {
                    pendingMediaPoint = null;
                    mediaInput.value = '';
                    setStatus('Media could not be added', false);
                };
                reader.readAsDataURL(file);
            });

            root.appendChild(mediaInput);
            return mediaInput;
        }

        function defaultMediaPoint() {
            return { x: 0.34, y: 0.24 };
        }

        function openMediaChooser(point) {
            pendingMediaPoint = point || defaultMediaPoint();
            ensureMediaInput().click();
            setStatus('Choose an image to place on the paper', true);
        }

        root.querySelectorAll('[data-tool-menu-trigger]').forEach(function (button) {
            button.addEventListener('click', function (event) {
                var menu = button.closest('[data-tool-menu]');
                var isOpen = menu && menu.classList.contains('is-open');

                event.stopPropagation();
                closeToolMenus(root, menu);

                if (menu) {
                    menu.classList.toggle('is-open', !isOpen);
                    button.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                }
            });
        });

        root.querySelectorAll('[data-tool]').forEach(function (button) {
            button.addEventListener('click', function () {
                clearPendingQuickComment();
                setTool(button.dataset.tool);
                closeToolMenus(root);

                if (button.dataset.tool === 'media') {
                    openMediaChooser(defaultMediaPoint());
                }
            });
        });

        root.querySelectorAll('[data-quick-comment]').forEach(function (button) {
            button.addEventListener('click', function () {
                root.dataset.pendingQuickComment = button.dataset.quickComment || '';
                root.querySelectorAll('[data-quick-comment]').forEach(function (item) {
                    item.classList.toggle('active', item === button);
                });
                setTool('comment');
                setStatus('Tap the paper to place: ' + root.dataset.pendingQuickComment, true);
            });
        });

        document.addEventListener('click', function (event) {
            if (!root.contains(event.target) || !event.target.closest('[data-tool-menu]')) {
                closeToolMenus(root);
            }
        });

        root.querySelectorAll('[data-action]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (readonly) {
                    return;
                }

                if (button.dataset.action === 'undo' && state.items.length > 0) {
                    redoStack.push(state.items.pop());
                    save('Undo');
                }

                if (button.dataset.action === 'redo' && redoStack.length > 0) {
                    state.items.push(redoStack.pop());
                    save('Redo');
                }

                if (button.dataset.action === 'clear' && state.items.length > 0 && window.confirm('Clear this annotation layer?')) {
                    redoStack = state.items.splice(0);
                    save('Layer cleared');
                }

                draw();
            });
        });

        if (!readonly) {
            canvas.addEventListener('pointerdown', function (event) {
                event.preventDefault();
                var point = pointFromEvent(event);
                var width = currentWidth();

                if (tool === 'select') {
                    if (hitResizeHandle(point)) {
                        resizingSelection = true;
                        resizeStartBounds = boundsForItem(state.items[selectedIndex]);
                        resizeStartItem = cloneItem(state.items[selectedIndex]);
                        setStatus('Resizing item', true);
                        draw();
                        return;
                    }

                    selectedIndex = hitTest(point);
                    movingSelection = selectedIndex >= 0;
                    lastMovePoint = point;
                    setStatus(selectedIndex >= 0 ? 'Selected item' : 'Nothing selected', true);
                    draw();
                    return;
                }

                if (tool === 'pan') {
                    if (surface) {
                        panningSurface = true;
                        panStartClient = { x: event.clientX, y: event.clientY };
                        panStartScroll = { left: surface.scrollLeft, top: surface.scrollTop };
                        canvas.setPointerCapture(event.pointerId);
                        setStatus('Panning paper', true);
                    }
                    return;
                }

                if (tool === 'media') {
                    openMediaChooser(point);
                    return;
                }

                if (tool === 'eraser') {
                    eraseAt(point);
                    return;
                }

                if (isTool(stampTools, tool)) {
                    state.items.push({ type: 'mark', tool: tool, color: currentColor(), width: width, x: point.x, y: point.y, size: 32 + width * 2 });
                    selectedIndex = state.items.length - 1;
                    redoStack = [];
                    save('Mark placed');
                    draw();
                    return;
                }

                if (isTool(textTools, tool)) {
                    placeText(point, root.dataset.pendingQuickComment || '');
                    return;
                }

                if (isTool(shapeTools, tool)) {
                    drawing = true;
                    activeShape = { type: 'shape', tool: tool, color: currentColor(), width: width, x: point.x, y: point.y, x2: point.x, y2: point.y };
                    state.items.push(activeShape);
                    selectedIndex = state.items.length - 1;
                    redoStack = [];
                    canvas.setPointerCapture(event.pointerId);
                    setStatus('Drag to draw ' + tool, true);
                    return;
                }

                drawing = true;
                activeStroke = {
                    type: 'stroke',
                    tool: tool,
                    color: currentColor(),
                    width: tool === 'highlighter' ? Math.max(12, width * 3) : width,
                    points: [point]
                };
                state.items.push(activeStroke);
                selectedIndex = state.items.length - 1;
                redoStack = [];
                canvas.setPointerCapture(event.pointerId);
            });

            if (scrollableSurface) {
                canvas.addEventListener('wheel', function (event) {
                    if (event.ctrlKey) {
                        return;
                    }

                    event.preventDefault();
                    surface.scrollTop += event.deltaY;
                    surface.scrollLeft += event.deltaX;
                }, { passive: false });
            }

            canvas.addEventListener('pointermove', function (event) {
                if (panningSurface && panStartClient && panStartScroll && surface) {
                    surface.scrollLeft = panStartScroll.left - (event.clientX - panStartClient.x);
                    surface.scrollTop = panStartScroll.top - (event.clientY - panStartClient.y);
                    return;
                }

                if (resizingSelection && selectedIndex >= 0 && resizeStartBounds && resizeStartItem) {
                    resizeItem(state.items[selectedIndex], resizeStartItem, resizeStartBounds, pointFromEvent(event));
                    save();
                    draw();
                    return;
                }

                if (movingSelection && selectedIndex >= 0 && lastMovePoint) {
                    var movePoint = pointFromEvent(event);
                    moveItem(state.items[selectedIndex], movePoint.x - lastMovePoint.x, movePoint.y - lastMovePoint.y);
                    lastMovePoint = movePoint;
                    save();
                    draw();
                    return;
                }

                if (!drawing) {
                    return;
                }

                if (activeStroke) {
                    activeStroke.points.push(pointFromEvent(event));
                    save();
                    draw();
                }

                if (activeShape) {
                    var point = pointFromEvent(event);
                    activeShape.x2 = point.x;
                    activeShape.y2 = point.y;
                    save();
                    draw();
                }
            });

            canvas.addEventListener('pointerup', function () {
                if (panningSurface) {
                    panningSurface = false;
                    panStartClient = null;
                    panStartScroll = null;
                    setStatus('Paper positioned', true);
                    return;
                }

                if (resizingSelection) {
                    resizingSelection = false;
                    resizeStartBounds = null;
                    resizeStartItem = null;
                    save('Item resized');
                    draw();
                    return;
                }

                if (movingSelection) {
                    movingSelection = false;
                    lastMovePoint = null;
                    save('Item moved');
                    draw();
                    return;
                }

                if (activeShape) {
                    ensureShapeSize(activeShape);
                    save('Shape ready');
                    draw();
                } else if (activeStroke) {
                    save('Stroke ready');
                }

                drawing = false;
                activeStroke = null;
                activeShape = null;
            });

            canvas.addEventListener('pointercancel', function () {
                drawing = false;
                movingSelection = false;
                resizingSelection = false;
                panningSurface = false;
                lastMovePoint = null;
                resizeStartBounds = null;
                resizeStartItem = null;
                panStartClient = null;
                panStartScroll = null;
                activeStroke = null;
                activeShape = null;
                save('Annotation ready');
            });

            window.addEventListener('keydown', function (event) {
                var activeElement = document.activeElement;
                var isTyping = activeElement && ['INPUT', 'TEXTAREA', 'SELECT'].indexOf(activeElement.tagName) !== -1;

                if (isTyping || selectedIndex < 0 || !state.items[selectedIndex]) {
                    return;
                }

                if (event.key === 'Delete' || event.key === 'Backspace') {
                    event.preventDefault();
                    redoStack.push(state.items.splice(selectedIndex, 1)[0]);
                    selectedIndex = -1;
                    save('Selected item removed');
                    draw();
                }
            });
        }

        if (readonly) {
            root.querySelectorAll('button, input[type="color"], input[type="range"]').forEach(function (control) {
                control.disabled = true;
            });
        }

        setTool(tool);
        syncCanvasSize();
        window.addEventListener('resize', syncCanvasSize);

        if ('ResizeObserver' in window) {
            new ResizeObserver(syncCanvasSize).observe(canvas);
            if (scrollableSurface) {
                new ResizeObserver(syncCanvasSize).observe(surface);
                var paperContent = surface.querySelector(':scope > .paper-content');
                if (paperContent) {
                    new ResizeObserver(syncCanvasSize).observe(paperContent);
                }
            }
        }
    }

    function setupLayerControls(root) {
        var scope = root.closest('.marking-form') || document;

        root.querySelectorAll('[data-layer-toggle]').forEach(function (input) {
            function applyToggle() {
                var layer = input.dataset.layerToggle;

                if (!layer) {
                    return;
                }

                scope.classList.toggle('hide-layer-' + layer, !input.checked);
                root.querySelectorAll('[data-layer-control-pill="' + layer + '"]').forEach(function (pill) {
                    pill.classList.toggle('is-muted', !input.checked);
                });
                window.dispatchEvent(new Event('resize'));
            }

            input.addEventListener('change', applyToggle);
            applyToggle();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-annotation-workspace]').forEach(setupWorkspace);
        document.querySelectorAll('[data-layer-controls]').forEach(setupLayerControls);
    });
}());
