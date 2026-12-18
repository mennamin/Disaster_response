
const API = '../resourcesupply';

const form = document.getElementById('resourceForm');
const table = document.getElementById('resourcesTable');
const message = document.getElementById('message');

const resourceId = document.getElementById('resourceId');
const department = document.getElementById('department');
const resourceName = document.getElementById('resourceName');
const total = document.getElementById('total');
const available = document.getElementById('available');
const unit = document.getElementById('unit');

let resources = [];
let filterTimer;

function showMessage(text, isError = false) {
    message.textContent = text;
    message.className = isError
        ? 'message error'
        : 'message success';
}

function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);
}

async function request(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: {
            ...(options.body ? {
                'Content-Type': 'application/json'
            } : {}),
            ...(options.headers || {})
        }
    });

    let result;

    try {
        result = await response.json();
    } catch {
        throw new Error('The server returned an invalid response.');
    }

    if (!response.ok || result.success === false) {
        throw new Error(result.message || 'Request failed.');
    }

    return result;
}

async function loadResources() {
    table.innerHTML =
        '<tr><td colspan="7">Loading...</td></tr>';

    try {
        const filter = document
            .getElementById('departmentFilter')
            .value.trim();

        const url = filter
            ? `${API}/index?department=${encodeURIComponent(filter)}`
            : `${API}/index`;

        const result = await request(url);

        resources = result.supplies || [];

        const summary = result.summary || {};

        document.getElementById('resourceTypes').textContent =
            summary.resource_types ?? 0;

        document.getElementById('totalQuantity').textContent =
            summary.total_quantity ?? 0;

        document.getElementById('availableQuantity').textContent =
            summary.available_quantity ?? 0;

        document.getElementById('inUseQuantity').textContent =
            summary.in_use_quantity ?? 0;

        renderResources();

    } catch (error) {
        table.innerHTML =
            '<tr><td colspan="7">Could not load resources.</td></tr>';

        showMessage(error.message, true);
    }
}

function renderResources() {
    if (resources.length === 0) {
        table.innerHTML =
            '<tr><td colspan="7">No resources found.</td></tr>';
        return;
    }

    table.innerHTML = resources.map(item => {
        const inUse =
            Number(item.total_quantity) -
            Number(item.available_quantity);

        return `
            <tr>
                <td>${escapeHTML(item.department)}</td>
                <td>${escapeHTML(item.resource_name)}</td>
                <td>${Number(item.total_quantity)}</td>
                <td>${Number(item.available_quantity)}</td>
                <td>${inUse}</td>
                <td>${escapeHTML(item.unit)}</td>
                <td class="actions">
                    <button class="edit-btn"
                            data-action="edit"
                            data-id="${Number(item.id)}">Edit</button>

                    <button class="issue-btn"
                            data-action="issue"
                            data-id="${Number(item.id)}">Issue</button>

                    <button class="return-btn"
                            data-action="return"
                            data-id="${Number(item.id)}">Return</button>

                    <button class="delete-btn"
                            data-action="delete"
                            data-id="${Number(item.id)}">Delete</button>
                </td>
            </tr>
        `;
    }).join('');
}

function resetForm() {
    form.reset();
    resourceId.value = '';
    unit.value = 'unit';

    document.getElementById('formTitle').textContent =
        'Add New Resource';

    document.getElementById('saveBtn').textContent =
        'Add Resource';

    document.getElementById('cancelBtn').hidden = true;
}

form.addEventListener('submit', async event => {
    event.preventDefault();

    const id = resourceId.value;

    const data = {
        department: department.value.trim(),
        resource_name: resourceName.value.trim(),
        total_quantity: Number(total.value),
        available_quantity: Number(available.value),
        unit: unit.value.trim()
    };

    if (
        !Number.isInteger(data.total_quantity) ||
        !Number.isInteger(data.available_quantity) ||
        data.total_quantity < 0 ||
        data.available_quantity < 0 ||
        data.available_quantity > data.total_quantity
    ) {
        showMessage(
            'Check the quantities. Available cannot exceed total.',
            true
        );
        return;
    }

    try {
        const url = id
            ? `${API}/update/${id}`
            : `${API}/store`;

        await request(url, {
            method: id ? 'PUT' : 'POST',
            body: JSON.stringify(data)
        });

        showMessage(
            id
                ? 'Resource updated successfully.'
                : 'Resource added successfully.'
        );

        resetForm();
        await loadResources();

    } catch (error) {
        showMessage(error.message, true);
    }
});

table.addEventListener('click', async event => {
    const button = event.target.closest('button[data-action]');

    if (!button) return;

    const id = Number(button.dataset.id);
    const action = button.dataset.action;

    const item = resources.find(
        resource => Number(resource.id) === id
    );

    if (!item) return;

    if (action === 'edit') {
        resourceId.value = item.id;
        department.value = item.department;
        resourceName.value = item.resource_name;
        total.value = item.total_quantity;
        available.value = item.available_quantity;
        unit.value = item.unit;

        document.getElementById('formTitle').textContent =
            'Edit Resource';

        document.getElementById('saveBtn').textContent =
            'Save Changes';

        document.getElementById('cancelBtn').hidden = false;

        window.scrollTo({ top: 0, behavior: 'smooth' });
        return;
    }

    if (action === 'delete') {
        if (!confirm('Are you sure you want to delete this resource?')) {
            return;
        }

        try {
            await request(`${API}/destroy/${id}`, {
                method: 'DELETE'
            });

            showMessage('Resource deleted successfully.');
            await loadResources();

        } catch (error) {
            showMessage(error.message, true);
        }

        return;
    }

    if (action === 'issue' || action === 'return') {
        const answer = prompt('Enter quantity:');

        if (answer === null) return;

        const quantity = Number(answer);

        if (!Number.isInteger(quantity) || quantity <= 0) {
            showMessage('Enter a positive whole number.', true);
            return;
        }

        const endpoint = action === 'issue'
            ? 'issue'
            : 'returnStock';

        try {
            await request(`${API}/${endpoint}/${id}`, {
                method: 'POST',
                body: JSON.stringify({ quantity })
            });

            showMessage(
                action === 'issue'
                    ? 'Quantity issued successfully.'
                    : 'Quantity returned successfully.'
            );

            await loadResources();

        } catch (error) {
            showMessage(error.message, true);
        }
    }
});

document.getElementById('cancelBtn')
    .addEventListener('click', resetForm);

document.getElementById('refreshBtn')
    .addEventListener('click', loadResources);

document.getElementById('departmentFilter')
    .addEventListener('input', () => {
        clearTimeout(filterTimer);
        filterTimer = setTimeout(loadResources, 350);
    });

loadResources();
