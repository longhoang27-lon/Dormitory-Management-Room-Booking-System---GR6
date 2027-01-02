<div class="page-head">
    <h1>Rooms</h1>
    <a class="btn btn-primary" href="<?= url('/rooms/create') ?>">+ Add room</a>
</div>

<form method="get" action="<?= url('/rooms') ?>" class="search">
    <input name="q" value="<?= e($keyword) ?>" placeholder="Search by room number, building, or room type">
    <button class="btn" type="submit">Search</button>
</form>

<div class="table-wrap">
<table>
    <thead>
    <tr>
        <th>Building</th>
        <th>Floor</th>
        <th>Room</th>
        <th>Room type</th>
        <th>Gender</th>
        <th>Occupancy</th>
        <th>Available</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php if (empty($rooms)): ?>
        <tr><td colspan="9" class="muted">No rooms found.</td></tr>
    <?php endif; ?>
    <?php foreach ($rooms as $r): ?>
        <?php
            $statusClass = '';
            if ($r['status'] === 'AVAILABLE') {
                $statusClass = 'badge-active';
            } elseif ($r['status'] === 'OCCUPIED' || $r['status'] === 'INACTIVE') {
                $statusClass = 'badge-suspended';
            }
        ?>
        <tr>
            <td><?= e($r['building_code']) ?> - <?= e($r['building_name']) ?></td>
            <td><?= (int) $r['floor_number'] ?></td>
            <td><?= e($r['room_number']) ?></td>
            <td><?= e($r['type_name']) ?></td>
            <td><?= e($r['gender_type']) ?></td>
            <td><?= (int) $r['occupied_beds'] ?> / <?= (int) $r['capacity'] ?> (<?= (int) $r['total_beds'] ?> created)</td>
            <td><?= (int) $r['available_beds'] ?></td>
            <td><span class="badge <?= $statusClass ?>"><?= e($r['status']) ?></span></td>
            <td class="actions">
                <a class="btn btn-small" href="<?= url('/rooms/edit?id=' . (int) $r['room_id']) ?>">Edit</a>
                <form method="post" action="<?= url('/rooms/delete') ?>" class="inline"
                      onsubmit="return confirm('Delete room #<?= (int) $r['room_id'] ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $r['room_id'] ?>">
                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>