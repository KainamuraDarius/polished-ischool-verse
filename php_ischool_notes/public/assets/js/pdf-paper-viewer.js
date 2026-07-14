(function () {
    var PDFJS_SOURCE = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@4.10.38/build/pdf.mjs';
    var PDFJS_WORKER = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@4.10.38/build/pdf.worker.mjs';
    var pdfjsPromise = null;

    function setStatus(viewer, message) {
        var status = viewer.querySelector('[data-pdf-status]');
        if (status) {
            status.textContent = message;
        }
    }

    function syncWorkspace() {
        window.dispatchEvent(new Event('resize'));
        document.dispatchEvent(new CustomEvent('pdf-paper-rendered'));
    }

    function loadPdfJs() {
        if (window.pdfjsLib) {
            return Promise.resolve(window.pdfjsLib);
        }

        if (!pdfjsPromise) {
            pdfjsPromise = import(PDFJS_SOURCE).then(function (module) {
                var pdfjs = module || window.pdfjsLib;
                if (!pdfjs || !pdfjs.getDocument) {
                    throw new Error('PDF.js did not expose getDocument.');
                }

                pdfjs.GlobalWorkerOptions.workerSrc = PDFJS_WORKER;
                window.pdfjsLib = pdfjs;
                return pdfjs;
            });
        }

        return pdfjsPromise;
    }

    function setupPdfPaperViewer(viewer) {
        var url = viewer.dataset.pdfUrl;
        var pages = viewer.querySelector('[data-pdf-pages]');
        var zoomLabel = viewer.querySelector('[data-pdf-zoom]');
        var zoom = 1.1;
        var renderToken = 0;
        var loadedDocument = null;

        if (!url || !pages) {
            return;
        }

        function updateZoomLabel() {
            if (zoomLabel) {
                zoomLabel.textContent = Math.round(zoom * 100) + '%';
            }
        }

        function showNativeFallback(message) {
            viewer.classList.remove('is-pdfjs-ready');
            viewer.classList.add('is-native-fallback');
            setStatus(viewer, message || 'Native PDF viewer active');
            syncWorkspace();
        }

        function clearRenderedPages() {
            pages.querySelectorAll('[data-pdf-rendered-page]').forEach(function (page) {
                page.remove();
            });
        }

        function renderWithPdfJs(pdfjs) {
            var token = ++renderToken;
            updateZoomLabel();
            viewer.classList.add('is-rendering');
            setStatus(viewer, 'Rendering paper pages...');

            var documentPromise = loadedDocument
                ? Promise.resolve(loadedDocument)
                : pdfjs.getDocument({ url: url, withCredentials: true }).promise.then(function (pdf) {
                    loadedDocument = pdf;
                    return pdf;
                });

            documentPromise.then(function (pdf) {
                if (token !== renderToken) {
                    return;
                }

                clearRenderedPages();
                viewer.classList.add('is-pdfjs-ready');
                viewer.classList.remove('is-native-fallback');
                setStatus(viewer, pdf.numPages + ' page' + (pdf.numPages === 1 ? '' : 's') + ' ready');

                var sequence = Promise.resolve();
                for (var pageNumber = 1; pageNumber <= pdf.numPages; pageNumber += 1) {
                    sequence = sequence.then(function (number) {
                        return pdf.getPage(number).then(function (page) {
                            if (token !== renderToken) {
                                return;
                            }

                            var viewport = page.getViewport({ scale: zoom });
                            var deviceScale = Math.max(1, window.devicePixelRatio || 1);
                            var pageShell = document.createElement('figure');
                            var canvas = document.createElement('canvas');
                            var caption = document.createElement('figcaption');
                            var context = canvas.getContext('2d');

                            pageShell.className = 'pdf-render-page';
                            pageShell.dataset.pdfRenderedPage = String(number);
                            canvas.width = Math.floor(viewport.width * deviceScale);
                            canvas.height = Math.floor(viewport.height * deviceScale);
                            canvas.style.width = viewport.width + 'px';
                            canvas.style.height = viewport.height + 'px';
                            caption.textContent = 'Page ' + number;

                            context.setTransform(deviceScale, 0, 0, deviceScale, 0, 0);
                            pageShell.appendChild(canvas);
                            pageShell.appendChild(caption);
                            pages.appendChild(pageShell);
                            syncWorkspace();

                            return page.render({ canvasContext: context, viewport: viewport }).promise.then(syncWorkspace);
                        });
                    }.bind(null, pageNumber));
                }

                return sequence.then(function () {
                    if (token === renderToken) {
                        viewer.classList.remove('is-rendering');
                        setStatus(viewer, pdf.numPages + ' page' + (pdf.numPages === 1 ? '' : 's') + ' rendered');
                        syncWorkspace();
                    }
                });
            }).catch(function () {
                viewer.classList.remove('is-rendering');
                showNativeFallback('Native PDF viewer active');
            });
        }

        viewer.querySelectorAll('[data-pdf-action]').forEach(function (button) {
            button.addEventListener('click', function () {
                var action = button.dataset.pdfAction;
                zoom = action === 'zoom-in'
                    ? Math.min(2.2, zoom + 0.15)
                    : Math.max(0.7, zoom - 0.15);

                updateZoomLabel();
                loadPdfJs().then(renderWithPdfJs).catch(function () {
                    showNativeFallback('Zoom needs PDF.js');
                });
            });
        });

        updateZoomLabel();
        showNativeFallback('Loading PDF paper...');
        loadPdfJs().then(renderWithPdfJs).catch(function () {
            showNativeFallback('Native PDF viewer active');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-pdf-paper-viewer]').forEach(setupPdfPaperViewer);
    });
}());
