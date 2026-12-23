(() => {
    'use strict';

    const services = window.connacionalesCatalog || [];
    const categories = window.connacionalesCategories || {};
    const search = document.querySelector('#catalog-search');
    const categoryFilter = document.querySelector('#category-filter');
    const dependencyFilter = document.querySelector('#dependency-filter');
    const categoryOptions = [...categoryFilter.options];
    const dependencyOptions = [...dependencyFilter.options];
    const cards = [...document.querySelectorAll('.service-card')];
    const resultsCount = document.querySelector('#results-count');
    const activeFilters = document.querySelector('#active-filters');
    const emptyState = document.querySelector('#empty-state');
    const dialog = document.querySelector('#service-dialog');
    const dialogContent = document.querySelector('#dialog-content');
    const directories = new Map([...document.querySelectorAll('template[data-office-directory]')]
        .map(template => [template.dataset.officeDirectory, template]));
    const requirementsJump = document.querySelector('#dialog-requirements-jump');
    const toast = document.querySelector('#action-toast');
    const menuToggle = document.querySelector('.menu-toggle');
    const siteNav = document.querySelector('.site-nav');
    const emergencyToggle = document.querySelector('#emergency-toggle');
    const emergencyPanel = document.querySelector('#emergency-panel');
    const emergencyCopyStatus = document.querySelector('#emergency-copy-status');
    const categoryLinks = [...document.querySelectorAll('[data-select-category]')];
    let selectedService = null;
    let openingButton = null;
    let toastTimer;

    const normalized = (value) => String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es-MX').replace(/\s+/g, ' ');
    const element = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    };
    const notify = (message) => {
        toast.textContent = message;
        toast.classList.add('visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.remove('visible'), 3500);
    };
    const servicesById = new Map(services.map((service) => [service.id, service]));
    const searchById = new Map(services.map((service) => [service.id, normalized([
        service.nombre,
        service.homoclave,
        service.dependencia,
        service.dependencia.replace(/\s/g, ''),
        service.motivo_inclusion,
        service.requisitos_observaciones,
    ].join(' '))]));
    const getService = (id) => servicesById.get(id);

    function updateCategoryUrl() {
        const url = new URL(window.location.href);
        if (categoryFilter.value) url.searchParams.set('categoria', categoryFilter.value);
        else url.searchParams.delete('categoria');
        window.history.replaceState(window.history.state, '', url);
    }

    function updateFilters() {
        const query = normalized(search.value.trim());
        const category = categoryFilter.value;
        const dependency = dependencyFilter.value;
        let count = 0;

        cards.forEach((card) => {
            const service = getService(card.dataset.serviceId);
            const matches = service
                && (!query || searchById.get(service.id).includes(query))
                && (!category || service.categoria === category)
                && (!dependency || service.dependencia === dependency);
            card.hidden = !matches;
            if (matches) count++;
        });

        resultsCount.textContent = count === 1 ? '1 trámite o servicio disponible' : `${count} trámites y servicios disponibles`;
        emptyState.hidden = count !== 0;
        activeFilters.replaceChildren();
        const labels = [
            query && `Búsqueda: ${search.value.trim()}`,
            category && categories[category],
            dependency,
        ].filter(Boolean);
        labels.forEach((label) => activeFilters.append(element('span', 'filter-chip', label)));
        categoryLinks.forEach((link) => {
            const selected = link.dataset.selectCategory === category;
            link.closest('[data-category-card]').classList.toggle('selected', selected);
            if (selected) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        });
    }

    function applyFacets(category = categoryFilter.value, dependency = dependencyFilter.value) {
        const compatibleCategories = new Set(services
            .filter(service => service.dependencia === dependency)
            .map(service => service.categoria));
        const compatibleDependencies = new Set(services
            .filter(service => service.categoria === category)
            .map(service => service.dependencia));

        categoryFilter.replaceChildren(...categoryOptions.filter(option =>
            !option.value || !dependency || compatibleCategories.has(option.value),
        ));
        dependencyFilter.replaceChildren(...dependencyOptions.filter(option =>
            !option.value || !category || compatibleDependencies.has(option.value),
        ));
        categoryFilter.value = category;
        dependencyFilter.value = dependency;
        updateFilters();
        updateCategoryUrl();
    }

    function resetFilters() {
        search.value = '';
        applyFacets('', '');
        search.focus();
    }

    function requirementBlocks(source) {
        const blocks = [];
        let previous = null;

        for (const rawLine of source.split(/\r\n?|\n/)) {
            const line = rawLine.trim();
            if (!line) {
                previous = null;
                continue;
            }

            const marker = line.match(/^((?:\d+[.)](?:-)?(?!\d)|\d+(?=\s+\p{L})|[IVXLCDM]+\.(?:-)?(?!\p{L})|[a-zñ][.)]|[•●▪*]|[-–](?=\s)))\s*(.+)$/iu);
            if (marker) {
                const [, label, text] = marker;
                const continuation = /^[a-zñ][.)]$/iu.test(label);
                blocks.push({ type: 'item', label, text, continuation });
            } else if (previous && previous.type !== 'heading'
                && !/[.!?:;]$/.test(previous.text)
                && (/^[\p{Ll}(]/u.test(line) || /\b(?:a|de|del|en|la|las|los|o|para|por|y)$/iu.test(previous.text))) {
                previous.text += ` ${line}`;
                continue;
            } else {
                const isHeading = line.length <= 95
                    && /^\p{Lu}/u.test(line)
                    && (line.endsWith(':') || line === line.toLocaleUpperCase('es-MX'));
                blocks.push({ type: isHeading ? 'heading' : 'paragraph', text: line });
            }
            previous = blocks.at(-1);
        }

        return blocks;
    }

    function addRequirements(source) {
        if (!source) return;

        const section = element('section', 'detail-section detail-source detail-requirements');
        const heading = element('h3', '', 'Requisitos y observaciones');
        heading.tabIndex = -1;
        section.append(heading);

        let list = null;
        let numbered = false;
        for (const block of requirementBlocks(source)) {
            if (block.type !== 'item') {
                const isHeading = block.type === 'heading';
                section.append(element(isHeading ? 'h4' : 'p', isHeading ? 'detail-subheading' : 'detail-paragraph', block.text));
                list = null;
                numbered = false;
                continue;
            }

            if (!list) {
                list = element('ul', 'detail-requirements-list');
                list.setAttribute('role', 'list');
                section.append(list);
            }
            if (/^\d/.test(block.label)) numbered = true;
            const item = element('li', numbered && block.continuation ? 'detail-inciso' : '');
            item.append(element('span', 'detail-marker', block.label), element('span', '', block.text));
            list.append(item);
        }
        dialogContent.append(section);
    }

    function showDetail(id, button) {
        const service = getService(id);
        if (!service) return;
        selectedService = service;
        openingButton = button;
        document.querySelector('#dialog-code').textContent = service.homoclave;
        document.querySelector('#dialog-title').textContent = service.nombre;
        document.querySelector('#dialog-meta').textContent = `${service.dependencia} · ${categories[service.categoria] || ''}`;
        dialogContent.replaceChildren();
        if (service.motivo_inclusion !== null) {
            const purpose = element('section', 'detail-section detail-purpose');
            purpose.append(element('h3', '', 'Motivo de inclusión'), element('p', 'source-text', service.motivo_inclusion));
            dialogContent.append(purpose);
        }
        const directory = directories.get(service.dependencia);
        const codes = directory?.dataset.officeCodes?.split(' ');
        if (directory && (!codes || codes.includes(service.homoclave))) {
            const offices = directory.content.cloneNode(true);
            const reference = offices.querySelector('[data-reference-code]');
            if (reference && reference.dataset.referenceCode !== service.homoclave) reference.remove();
            dialogContent.append(offices);
        }

        const requirements = service.requisitos_observaciones;
        addRequirements(requirements);
        requirementsJump.hidden = !requirements || requirements.length < 700;
        const contact = service.contacto;
        if (contact?.correo || contact?.telefono) {
            const section = element('section', 'detail-section');
            section.append(element('h3', '', 'Información de contacto'));
            if (contact.correo) {
                const p = element('p');
                const link = element('a', '', contact.correo);
                link.href = `mailto:${contact.correo}`;
                p.append('Correo: ', link);
                section.append(p);
            }
            if (contact.telefono) {
                const p = element('p');
                const link = element('a', '', contact.telefono);
                link.href = `tel:${contact.telefono}`;
                p.append('Teléfono: ', link, contact.extension ? ` · Extensión ${contact.extension}` : '');
                section.append(p);
            }
            dialogContent.append(section);
        }
        dialog.showModal();
        dialogContent.scrollTop = 0;
        window.connacionalesAnalytics?.track('tramite_view', service.id);
        document.querySelector('#dialog-close').focus();
    }

    function closeDetail() {
        dialog.close();
    }

    function serviceAsText(service) {
        const lines = [
            service.nombre,
            `Homoclave: ${service.homoclave}`,
            `Dependencia: ${service.dependencia}`,
            `Categoría: ${categories[service.categoria] || ''}`,
        ];
        if (service.motivo_inclusion !== null) lines.push('', 'Motivo de inclusión', service.motivo_inclusion);
        const directory = dialogContent.querySelector('.detail-offices');
        if (directory) {
            lines.push('');
            for (const item of directory.querySelectorAll('h3, h4, p')) {
                const link = item.querySelector('a[href^="https:"]');
                lines.push(item.textContent.trim() + (link ? ': ' + link.href : ''));
            }
        }
        if (service.requisitos_observaciones !== null) lines.push('', 'Requisitos y observaciones', service.requisitos_observaciones);
        const contact = service.contacto;
        if (contact?.correo) lines.push('', `Correo: ${contact.correo}`);
        if (contact?.telefono) lines.push(`Teléfono: ${contact.telefono}${contact.extension ? `, extensión ${contact.extension}` : ''}`);
        return lines.join('\n');
    }

    search.addEventListener('input', updateFilters);
    categoryFilter.addEventListener('change', () => {
        const category = categoryFilter.value;
        if (category) search.value = '';
        applyFacets(category, category ? '' : dependencyFilter.value);
    });
    dependencyFilter.addEventListener('change', () => {
        const dependency = dependencyFilter.value;
        if (dependency) search.value = '';
        applyFacets(dependency ? '' : categoryFilter.value, dependency);
    });
    document.querySelector('#clear-filters').addEventListener('click', resetFilters);
    document.querySelector('#empty-reset').addEventListener('click', resetFilters);
    categoryLinks.forEach((link) => link.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        search.value = '';
        applyFacets(link.dataset.selectCategory, '');
        document.querySelector('#tramites').scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
    }));
    document.querySelectorAll('[data-open-service]').forEach((button) => button.addEventListener('click', () => showDetail(button.dataset.openService, button)));
    document.querySelector('#dialog-close').addEventListener('click', closeDetail);
    requirementsJump.addEventListener('click', () => {
        const heading = dialogContent.querySelector('.detail-requirements h3');
        if (!heading) return;
        heading.focus({ preventScroll: true });
        heading.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
    });
    document.querySelector('#close-service').addEventListener('click', closeDetail);
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) closeDetail();
    });
    dialog.addEventListener('close', () => openingButton?.focus());
    document.querySelector('#copy-service').addEventListener('click', async () => {
        if (!selectedService) return;
        try {
            await navigator.clipboard.writeText(serviceAsText(selectedService));
            window.connacionalesAnalytics?.track('tramite_copy', selectedService.id);
            notify('Información copiada al portapapeles.');
        } catch {
            notify('No fue posible copiar la información. Revisa los permisos del navegador.');
        }
    });
    document.querySelector('#print-service').addEventListener('click', () => {
        if (!selectedService) return;
        const sheet = document.querySelector('#print-content');
        const date = new Date().toLocaleDateString('es-MX', { timeZone: 'America/Mexico_City' });
        document.querySelector('#print-date').textContent = `Impresión: ${date}`;
        sheet.replaceChildren(
            element('h1', '', selectedService.nombre),
            element('p', 'print-meta', `Homoclave: ${selectedService.homoclave} · ${selectedService.dependencia}`),
            dialogContent.cloneNode(true),
        );
        sheet.querySelectorAll('.detail-offices details').forEach(details => details.open = true);
        window.connacionalesAnalytics?.track('tramite_print', selectedService.id);
        window.print();
    });
    menuToggle.addEventListener('click', () => {
        const isOpen = siteNav.classList.toggle('open');
        menuToggle.setAttribute('aria-expanded', String(isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Cerrar menú' : 'Abrir menú');
    });
    emergencyToggle.addEventListener('click', () => {
        if (siteNav.classList.contains('open')) menuToggle.click();
        emergencyPanel.showModal();
        emergencyToggle.setAttribute('aria-expanded', 'true');
    });
    emergencyPanel.addEventListener('close', () => {
        emergencyToggle.setAttribute('aria-expanded', 'false');
        emergencyCopyStatus.textContent = '';
        emergencyToggle.focus({ preventScroll: true });
    });
    emergencyPanel.addEventListener('click', (event) => {
        if (event.target !== emergencyPanel) return;
        const bounds = emergencyPanel.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right) emergencyPanel.close();
    });
    emergencyPanel.querySelectorAll('[data-copy-phone]').forEach((button) => {
        button.addEventListener('click', async () => {
            const number = button.dataset.copyPhone;
            try {
                await navigator.clipboard.writeText(number);
                emergencyCopyStatus.textContent = `Número copiado: ${number}.`;
            } catch {
                emergencyCopyStatus.textContent = 'No se pudo copiar el número. Puedes seleccionarlo o tocarlo para llamar.';
            }
        });
    });
    const navLinks = [...siteNav.querySelectorAll('a')];
    const navIndicator = siteNav.querySelector('.nav-indicator');
    const header = document.querySelector('.site-header');
    let activeLink = navLinks[0];
    let scrollFrame = 0;
    let navigationLockUntil = 0;
    let navigationLockTimer;

    const moveIndicator = (link, animate = true) => {
        if (!link || !link.offsetWidth) return;
        if (!animate) navIndicator.style.transition = 'none';
        navIndicator.style.width = `${link.offsetWidth}px`;
        navIndicator.style.transform = `translateX(${link.offsetLeft}px)`;
        siteNav.classList.add('has-indicator');
        if (!animate) requestAnimationFrame(() => { navIndicator.style.transition = ''; });
    };

    const setActiveLink = (link, animate = true) => {
        if (!link) return;
        activeLink = link;
        navLinks.forEach((item) => {
            if (item === link) item.setAttribute('aria-current', 'page');
            else item.removeAttribute('aria-current');
        });
        moveIndicator(link, animate);
    };

    const activeLinkAtScroll = () => {
        if (window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 4) {
            return navLinks[navLinks.length - 1];
        }
        const marker = window.scrollY + header.offsetHeight + Math.min(90, window.innerHeight * 0.18);
        return navLinks.reduce((current, link) => {
            const section = document.getElementById(link.hash.slice(1));
            return section && section.getBoundingClientRect().top + window.scrollY <= marker ? link : current;
        }, navLinks[0]);
    };

    const updateActiveOnScroll = () => {
        scrollFrame = 0;
        if (performance.now() >= navigationLockUntil) setActiveLink(activeLinkAtScroll());
    };

    navLinks.forEach((link) => {
        link.addEventListener('click', () => {
            setActiveLink(link);
            navigationLockUntil = performance.now() + 1000;
            clearTimeout(navigationLockTimer);
            navigationLockTimer = setTimeout(updateActiveOnScroll, 1050);
            siteNav.classList.remove('open');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Abrir menú');
        });
        link.addEventListener('pointerenter', () => moveIndicator(link));
    });
    siteNav.addEventListener('pointerleave', () => moveIndicator(activeLink));
    siteNav.addEventListener('focusin', (event) => {
        if (event.target.matches('a')) moveIndicator(event.target);
    });
    siteNav.addEventListener('focusout', (event) => {
        if (!siteNav.contains(event.relatedTarget)) moveIndicator(activeLink);
    });
    window.addEventListener('scroll', () => {
        if (!scrollFrame) scrollFrame = requestAnimationFrame(updateActiveOnScroll);
    }, { passive: true });
    window.addEventListener('resize', () => setActiveLink(activeLinkAtScroll(), false));
    window.addEventListener('load', () => setActiveLink(activeLinkAtScroll(), false), { once: true });
    document.fonts?.ready.then(() => moveIndicator(activeLink, false));
    setActiveLink(activeLinkAtScroll(), false);
    applyFacets();
})();
