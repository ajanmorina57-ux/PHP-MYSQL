const vehicleForm = document.querySelector('#vehicle-form');
const manufacturer = vehicleForm.elements.namedItem('brand_id');
const model = vehicleForm.elements.namedItem('model_id');
const placeholder = model.options[0];
const modelOptions = Array.from(model.options).slice(1);

function updateModelOptions() {
    const previousModel = model.value;
    const matches = modelOptions.filter(option => option.dataset.brand === manufacturer.value);
    placeholder.textContent = manufacturer.value
        ? (matches.length ? 'Select…' : 'No models for this manufacturer')
        : 'Select a manufacturer first';
    model.replaceChildren(placeholder, ...matches);
    model.value = matches.some(option => option.value === previousModel) ? previousModel : '';
}

manufacturer.addEventListener('change', updateModelOptions);
updateModelOptions();
