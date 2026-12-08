(() => {
    'use strict';

    const services = window.connacionalesCatalog || [];
    const categories = window.connacionalesCategories || {};
    const search = document.querySelector('#catalog-search');
    const categoryFilter = document.querySelector('#category-filter');
    const dependencyFilter = document.querySelector('#dependency-filter');
    const cards = [...document.querySelectorAll('.service-card')];
    const resultsCount = document.querySelector('#results-count');
    const activeFilters = document.querySelector('#active-filters');
    const emptyState = document.querySelector('#empty-state');
    const dialog = document.querySelector('#service-dialog');
    const dialogContent = document.querySelector('#dialog-content');
    const toast = document.querySelector('#action-toast');
    const menuToggle = document.querySelector('.menu-toggle');
    const siteNav = document.querySelector('.site-nav');
    let selectedService = null;
    let openingButton = null;
    let toastTimer;

    const normalized = (value) => String(value ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es-MX');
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
    const getService = (id) => services.find((service) => service.id === id);

    function updateFilters() {
        const query = normalized(search.value.trim());
        const category = categoryFilter.value;
        const dependency = dependencyFilter.value;
        let count = 0;

        cards.forEach((card) => {
            const service = getService(card.dataset.serviceId);
            const matches = service
                && (!query || normalized(JSON.stringify(service)).includes(query))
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
            category && categories[category]?.nombre,
            dependency,
        ].filter(Boolean);
        labels.forEach((label) => activeFilters.append(element('span', 'filter-chip', label)));
        document.querySelectorAll('[data-category-card]').forEach((card) => {
            const selected = card.dataset.categoryCard === category;
            card.classList.toggle('selected', selected);
            card.querySelector('button').setAttribute('aria-pressed', String(selected));
        });
    }

    function resetFilters() {
        search.value = '';
        categoryFilter.value = '';
        dependencyFilter.value = '';
        updateFilters();
        search.focus();
    }

    function addTextSection(title, content, type = 'p') {
        const section = element('section', 'detail-section');
        section.append(element('h3', '', title));
        if (type === 'p') {
            section.append(element('p', '', content));
        } else {
            const list = element(type, 'detail-list');
            content.forEach((item) => {
                const li = element('li');
                li.append(element('span', '', typeof item === 'string' ? item : item.texto));
                if (item.subitems?.length) {
                    const sublist = element('ul', 'detail-sublist');
                    item.subitems.forEach((subitem) => sublist.append(element('li', '', subitem)));
                    li.append(sublist);
                }
                list.append(li);
            });
            section.append(list);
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
        document.querySelector('#dialog-meta').textContent = `${service.dependencia} · ${categories[service.categoria]?.nombre || ''}`;
        dialogContent.replaceChildren();
        addTextSection('¿En qué podemos ayudarte?', service.descripcion);
        if (service.requisitos.length) addTextSection('Requisitos', service.requisitos, 'ol');
        if (service.requisitos_condicionales.length) addTextSection('Requisitos adicionales, según aplique', service.requisitos_condicionales, 'ul');
        if (service.observaciones.length) {
            const section = element('section', 'detail-section');
            section.append(element('h3', '', 'Observaciones importantes'));
            service.observaciones.forEach((observation) => {
                const block = element('div', 'detail-note');
                block.append(element('h4', '', observation.titulo));
                block.append(element('p', '', observation.descripcion));
                if (observation.items?.length) {
                    const list = element('ul', 'detail-sublist');
                    observation.items.forEach((item) => list.append(element('li', '', item)));
                    block.append(list);
                }
                section.append(block);
            });
            dialogContent.append(section);
        }
        if (service.modalidades_atencion.length) {
            const section = element('section', 'detail-section');
            section.append(element('h3', '', 'Modalidades de atención'));
            const grid = element('div', 'modality-grid');
            service.modalidades_atencion.forEach((modality) => {
                const card = element('div', 'modality-card');
                card.append(element('h4', '', modality.nombre), element('p', '', modality.descripcion));
                grid.append(card);
            });
            section.append(grid);
            dialogContent.append(section);
        }
        if (service.correo || service.telefono) {
            const section = element('section', 'detail-section');
            section.append(element('h3', '', 'Información de contacto'));
            if (service.correo) {
                const p = element('p');
                const link = element('a', '', service.correo);
                link.href = `mailto:${service.correo}`;
                p.append('Correo: ', link);
                section.append(p);
            }
            if (service.telefono) {
                const p = element('p');
                const link = element('a', '', service.telefono);
                link.href = `tel:${service.telefono}`;
                p.append('Teléfono: ', link, service.extension ? ` · Extensión ${service.extension}` : '');
                section.append(p);
            }
            dialogContent.append(section);
        }
        dialog.showModal();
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
            `Categoría: ${categories[service.categoria]?.nombre || ''}`,
            '',
            '¿En qué podemos ayudarte?',
            service.descripcion,
        ];
        if (service.requisitos.length) {
            lines.push('', 'Requisitos');
            service.requisitos.forEach((item, index) => {
                lines.push(`${index + 1}. ${item.texto}`);
                item.subitems?.forEach((subitem) => lines.push(`   - ${subitem}`));
            });
        }
        if (service.requisitos_condicionales.length) {
            lines.push('', 'Requisitos adicionales, según aplique');
            service.requisitos_condicionales.forEach((item) => lines.push(`- ${item}`));
        }
        if (service.observaciones.length) {
            lines.push('', 'Observaciones importantes');
            service.observaciones.forEach((item) => {
                lines.push(item.titulo, item.descripcion);
                item.items?.forEach((entry) => lines.push(`- ${entry}`));
            });
        }
        if (service.modalidades_atencion.length) {
            lines.push('', 'Modalidades de atención');
            service.modalidades_atencion.forEach((item) => lines.push(item.nombre, item.descripcion));
        }
        if (service.correo) lines.push('', `Correo: ${service.correo}`);
        if (service.telefono) lines.push(`Teléfono: ${service.telefono}${service.extension ? `, extensión ${service.extension}` : ''}`);
        return lines.join('\n');
    }

    search.addEventListener('input', updateFilters);
    categoryFilter.addEventListener('change', updateFilters);
    dependencyFilter.addEventListener('change', updateFilters);
    document.querySelector('#clear-filters').addEventListener('click', resetFilters);
    document.querySelector('#empty-reset').addEventListener('click', resetFilters);
    document.querySelectorAll('[data-select-category]').forEach((button) => button.addEventListener('click', () => {
        categoryFilter.value = button.dataset.selectCategory;
        search.value = '';
        dependencyFilter.value = '';
        updateFilters();
        document.querySelector('#tramites').scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
    }));
    document.querySelectorAll('[data-open-service]').forEach((button) => button.addEventListener('click', () => showDetail(button.dataset.openService, button)));
    document.querySelector('#dialog-close').addEventListener('click', closeDetail);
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
        const sheet = document.querySelector('#print-sheet');
        sheet.replaceChildren();
        sheet.append(
            element('p', 'print-brand', 'Ventanilla de Atención a Connacionales · Nezahualcóyotl'),
            element('h1', '', selectedService.nombre),
            element('p', '', `${selectedService.homoclave} · ${selectedService.dependencia}`),
            dialogContent.cloneNode(true),
        );
        window.connacionalesAnalytics?.track('tramite_print', selectedService.id);
        window.print();
    });
    menuToggle.addEventListener('click', () => {
        const isOpen = siteNav.classList.toggle('open');
        menuToggle.setAttribute('aria-expanded', String(isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Cerrar menú' : 'Abrir menú');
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
    updateFilters();
})();
