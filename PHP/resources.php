
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resource Supply Management</title>
    <link rel="stylesheet" href="../CSS/res.css">
    <script src="../JS/res.js" defer></script>
</head>
<body>

<main class="container">
    <header class="page-header">
        <div>
            <p class="eyebrow">DISASTER RESPONSE SYSTEM</p>
            <h1>Resource Supply Management</h1>
            <p>Monitor and manage available department resources.</p>
        </div>
        <button id="refreshBtn" class="secondary-btn" type="button">
            Refresh
        </button>
    </header>

    <div id="message" class="message" role="status"></div>

    <section class="summary-grid">
        <article class="summary-card">
            <span>Resource Types</span>
            <strong id="resourceTypes">0</strong>
        </article>
        <article class="summary-card">
            <span>Total Quantity</span>
            <strong id="totalQuantity">0</strong>
        </article>
        <article class="summary-card">
            <span>Available Quantity</span>
            <strong id="availableQuantity">0</strong>
        </article>
        <article class="summary-card">
            <span>In Use Quantity</span>
            <strong id="inUseQuantity">0</strong>
        </article>
    </section>

    <section class="panel">
        <div class="section-heading">
            <div>
                <h2 id="formTitle">Add New Resource</h2>
                <p>Add or update resources assigned to a department.</p>
            </div>
        </div>

        <form id="resourceForm">
            <input type="hidden" id="resourceId">

            <div class="form-grid">
                <label>
                    Department
                    <input id="department" type="text"
                           maxlength="80" required
                           placeholder="e.g. Hospital">
                </label>

                <label>
                    Resource Name
                    <input id="resourceName" type="text"
                           maxlength="120" required
                           placeholder="e.g. Ambulance">
                </label>

                <label>
                    Total Quantity
                    <input id="total" type="number"
                           min="0" step="1" required>
                </label>

                <label>
                    Available Quantity
                    <input id="available" type="number"
                           min="0" step="1" required>
                </label>

                <label>
                    Unit
                    <input id="unit" type="text"
                           maxlength="30" required value="unit">
                </label>
            </div>

            <div class="form-actions">
                <button type="submit" id="saveBtn" class="primary-btn">
                    Add Resource
                </button>
                <button type="button" id="cancelBtn"
                        class="secondary-btn" hidden>
                    Cancel Edit
                </button>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="section-heading">
            <div>
                <h2>Resources Inventory</h2>
                <p>Current resources stored in the database.</p>
            </div>

            <input id="departmentFilter" type="search"
                   placeholder="Filter by department">
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Department</th>
                        <th>Resource</th>
                        <th>Total</th>
                        <th>Available</th>
                        <th>In Use</th>
                        <th>Unit</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="resourcesTable">
                    <tr>
                        <td colspan="7">Loading resources...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</main>

</body>
</html>
