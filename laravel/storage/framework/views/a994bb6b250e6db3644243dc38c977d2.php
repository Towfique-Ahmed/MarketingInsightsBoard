<?php $__env->startSection('title', 'Social Media'); ?>

<?php $__env->startSection('topbar-actions'); ?>
    <a href="<?php echo e(route('social.export', ['month'=>$month,'year'=>$year])); ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-download me-1"></i>Export CSV
    </a>
    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#importModal">
        <i class="bi bi-upload me-1"></i>Import CSV
    </button>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i>Add Post
    </button>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <?php if (isset($component)) { $__componentOriginala160ddafd7becaa9fd851661e2c8884e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala160ddafd7becaa9fd851661e2c8884e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.month-year-filter','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('month-year-filter'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala160ddafd7becaa9fd851661e2c8884e)): ?>
<?php $attributes = $__attributesOriginala160ddafd7becaa9fd851661e2c8884e; ?>
<?php unset($__attributesOriginala160ddafd7becaa9fd851661e2c8884e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala160ddafd7becaa9fd851661e2c8884e)): ?>
<?php $component = $__componentOriginala160ddafd7becaa9fd851661e2c8884e; ?>
<?php unset($__componentOriginala160ddafd7becaa9fd851661e2c8884e); ?>
<?php endif; ?>
            <div class="d-flex gap-3 text-center">
                <div><div class="fw-bold text-primary"><?php echo e($total); ?></div><div class="text-muted" style="font-size:0.72rem;">TOTAL</div></div>
                <div><div class="fw-bold" style="color:#1877f2;"><?php echo e($withFb); ?></div><div class="text-muted" style="font-size:0.72rem;">FACEBOOK</div></div>
                <div><div class="fw-bold" style="color:#0077b5;"><?php echo e($withLi); ?></div><div class="text-muted" style="font-size:0.72rem;">LINKEDIN</div></div>
                <div><div class="fw-bold" style="color:#1da1f2;"><?php echo e($withTw); ?></div><div class="text-muted" style="font-size:0.72rem;">TWITTER</div></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Title</th>
                        <th>Facebook</th>
                        <th>LinkedIn</th>
                        <th>Twitter/X</th>
                        <th>Notes</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $posts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="text-muted small text-nowrap"><?php echo e($post->post_date ?: '—'); ?></td>
                        <td class="fw-medium"><?php echo e(Str::limit($post->title, 55)); ?></td>
                        <td>
                            <?php if($post->fb_url): ?>
                                <a href="<?php echo e($post->fb_url); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                    <i class="bi bi-facebook text-primary"></i>
                                </a>
                            <?php else: ?> <span class="text-muted">—</span> <?php endif; ?>
                        </td>
                        <td>
                            <?php if($post->linkedin_url): ?>
                                <a href="<?php echo e($post->linkedin_url); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                    <i class="bi bi-linkedin" style="color:#0077b5;"></i>
                                </a>
                            <?php else: ?> <span class="text-muted">—</span> <?php endif; ?>
                        </td>
                        <td>
                            <?php if($post->twitter_url): ?>
                                <a href="<?php echo e($post->twitter_url); ?>" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                    <i class="bi bi-twitter-x"></i>
                                </a>
                            <?php else: ?> <span class="text-muted">—</span> <?php endif; ?>
                        </td>
                        <td><span class="text-muted small"><?php echo e(Str::limit($post->notes, 40) ?: '—'); ?></span></td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-primary btn-edit"
                                data-id="<?php echo e($post->id); ?>"
                                data-title="<?php echo e($post->title); ?>"
                                data-post_date="<?php echo e($post->post_date); ?>"
                                data-month="<?php echo e($post->month); ?>"
                                data-year="<?php echo e($post->year); ?>"
                                data-fb_url="<?php echo e($post->fb_url); ?>"
                                data-linkedin_url="<?php echo e($post->linkedin_url); ?>"
                                data-twitter_url="<?php echo e($post->twitter_url); ?>"
                                data-notes="<?php echo e($post->notes); ?>"
                                data-bs-toggle="modal" data-bs-target="#editModal">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger btn-delete"
                                data-id="<?php echo e($post->id); ?>" data-title="<?php echo e($post->title); ?>"
                                data-bs-toggle="modal" data-bs-target="#deleteModal">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>No social posts found.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if($posts->hasPages()): ?>
    <div class="card-footer bg-white py-2"><?php echo e($posts->links()); ?></div>
    <?php endif; ?>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Social Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?php echo e(route('social.store')); ?>" method="POST">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-medium">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Post Date</label>
                            <input type="date" name="post_date" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Month</label>
                            <select name="month" class="form-select">
                                <option value="">—</option>
                                <?php $__currentLoopData = range(1,12); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($m); ?>"><?php echo e(date('F', mktime(0,0,0,$m,1))); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Year</label>
                            <select name="year" class="form-select">
                                <option value="">—</option>
                                <?php $__currentLoopData = range(now()->year, now()->year - 5); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $y): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($y); ?>" <?php echo e($y == now()->year ? 'selected' : ''); ?>><?php echo e($y); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium"><i class="bi bi-facebook text-primary me-1"></i>Facebook URL</label>
                            <input type="url" name="fb_url" class="form-control" placeholder="https://facebook.com/...">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium"><i class="bi bi-linkedin me-1" style="color:#0077b5;"></i>LinkedIn URL</label>
                            <input type="url" name="linkedin_url" class="form-control" placeholder="https://linkedin.com/...">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium"><i class="bi bi-twitter-x me-1"></i>Twitter/X URL</label>
                            <input type="url" name="twitter_url" class="form-control" placeholder="https://twitter.com/...">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Social Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editForm" method="POST">
                <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-medium">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="edit_title" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Post Date</label>
                            <input type="date" name="post_date" id="edit_post_date" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Month</label>
                            <select name="month" id="edit_month" class="form-select">
                                <option value="">—</option>
                                <?php $__currentLoopData = range(1,12); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($m); ?>"><?php echo e(date('F', mktime(0,0,0,$m,1))); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Year</label>
                            <select name="year" id="edit_year" class="form-select">
                                <option value="">—</option>
                                <?php $__currentLoopData = range(now()->year, now()->year - 5); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $y): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($y); ?>"><?php echo e($y); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Facebook URL</label>
                            <input type="url" name="fb_url" id="edit_fb_url" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">LinkedIn URL</label>
                            <input type="url" name="linkedin_url" id="edit_linkedin_url" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Twitter/X URL</label>
                            <input type="url" name="twitter_url" id="edit_twitter_url" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Notes</label>
                            <textarea name="notes" id="edit_notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title text-danger">Delete Post</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">Delete <strong id="delete_title"></strong>?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="deleteForm" method="POST"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button type="submit" class="btn btn-danger">Delete</button></form>
            </div>
        </div>
    </div>
</div>

<!-- Import Modal -->
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Import CSV</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form action="<?php echo e(route('social.import')); ?>" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <p class="text-muted small">Columns: <code>id, title, post_date, month, year, fb_url, linkedin_url, twitter_url, notes</code></p>
                    <input type="file" name="csv_file" class="form-control" accept=".csv,.txt" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script>
document.querySelectorAll('.btn-edit').forEach(btn => {
    btn.addEventListener('click', function() {
        const d = this.dataset;
        document.getElementById('editForm').action = '/social/' + d.id;
        document.getElementById('edit_title').value = d.title;
        document.getElementById('edit_post_date').value = d.post_date;
        document.getElementById('edit_month').value = d.month;
        document.getElementById('edit_year').value = d.year;
        document.getElementById('edit_fb_url').value = d.fb_url;
        document.getElementById('edit_linkedin_url').value = d.linkedin_url;
        document.getElementById('edit_twitter_url').value = d.twitter_url;
        document.getElementById('edit_notes').value = d.notes;
    });
});
document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('delete_title').textContent = this.dataset.title;
        document.getElementById('deleteForm').action = '/social/' + this.dataset.id;
    });
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/user/marketing-reports/laravel/resources/views/social/index.blade.php ENDPATH**/ ?>