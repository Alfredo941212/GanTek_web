document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-raza-selector]').forEach((component) => {
        const search = component.querySelector('#raza-busqueda');
        const select = component.querySelector('#raza');
        const empty = component.querySelector('#raza-sin-resultados');
        const customContainer = component.querySelector('[data-raza-personalizada]');
        const custom = component.querySelector('#raza-personalizada');

        // Filtra sin alterar el valor seleccionado ni distinguir acentos.
        const normalize = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
        search.addEventListener('input', () => {
            const query = normalize(search.value.trim());
            let matches = 0;
            select.querySelectorAll('optgroup').forEach((group) => {
                let visible = 0;
                group.querySelectorAll('option').forEach((option) => {
                    const matchesSearch = normalize(option.textContent).includes(query);
                    option.hidden = !matchesSearch && !option.selected;
                    if (matchesSearch) { visible++; matches++; }
                });
                group.hidden = visible === 0 && !group.querySelector('option:checked');
            });
            empty.hidden = matches > 0 || query === '';
        });

        // La opción personalizada mantiene el campo opcional del catálogo.
        const updateCustom = () => {
            const isCustom = select.value === 'Otra raza';
            customContainer.hidden = !isCustom;
            custom.disabled = !isCustom;
            custom.required = isCustom;
        };
        select.addEventListener('change', updateCustom);
        updateCustom();
    });
});
