<h2 style="margin-bottom:20px;">Dashboard</h2>

<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px;">
    <div class="card">
        <small>Total Employees</small>
        <h1><?= $total ?></h1>
    </div>
    <div class="card">
        <small>Active</small>
        <h1 style="color:var(--success);"><?= $active ?></h1>
    </div>
    <div class="card">
        <small>Inactive</small>
        <h1 style="color:var(--danger);"><?= $inactive ?></h1>
    </div>
</div>

<div class="card">
    <h3>Employees by Department</h3>
    <table>
        <?php foreach ($byDepartment as $row): ?>
            <tr>
                <td><?= $row['name'] ?></td>
                <td><?= $row['total'] ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>