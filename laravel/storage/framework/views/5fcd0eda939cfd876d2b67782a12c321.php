<?php $__env->startSection('title', 'Blog Posts'); ?>

<?php $__env->startSection('topbar-actions'); ?>
    <a href="<?php echo e(route('blogs.export', ['month'=>$month,'year'=>$year])); ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-download me-1"></i>Export CSV
    </a>
    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#importModal">
        <i class="bi bi-upload me-1"></i>Import CSV
    </button>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-lg me-1"></i>Add Blog
    </button>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<!-- Filters & Stats -->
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
                <div>
                    <div class="fw-bold text-primary"><?php echo e(number_format($total)); ?></div>
                    <div class="text-muted" style="font-size:0.72rem;">TOTAL</div>
                </div>
                <div>
                    <div class="fw-bold text-success"><?php echo e(number_format($totalViews)); ?></div>
                    <div class="text-muted" style="font-size:0.72rem;">VIEWS</div>
                </div>
                <div>
                    <div class="fw-bold text-warning"><?php echo e($avgRank ? number_format($avgRank, 1) : '—'); ?></div>
                    <div class="text-muted" style="font-size:0.72rem;">AVG RANK</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Title</th>
                        <th>Keywords</th>
                        <th>Views</th>
                        <th>Rank</th>
                        <th>AI Overview</th>
                        <th>Notes</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $posts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $post): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td class="text-nowrap text-muted small"><?php echo e($post->publish_date ?: '—'); ?></td>
                        <td>
                            <?php if($post->url): ?>
                                <a href="<?php echo e($post->url); ?>" target="_blank" class="text-decoration-none fw-medium">
                                    <?php echo e(Str::limit($post->title, 60)); ?> <i class="bi bi-box-arrow-up-right text-muted" style="font-size:.7rem;"></i>
                                </a>
                            <?php else: ?>
                                <span class="fw-medium"><?php echo e(Str::limit($post->title, 60)); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="text-muted small"><?php echo e(Str::limit($post->keywords, 40) ?: '—'); ?></span></td>
                        <td><?php echo e(number_format($post->views)); ?></td>
                        <td>
                            <?php if($post->rank): ?>
                                <span class="badge <?php echo e($post->rank <= 3 ? 'bg-success' : ($post->rank <= 10 ? 'bg-warning text-dark' : 'bg-secondary')); ?>">
                                    #<?php echo e($post->rank); ?>

                                </span>
                            <?php else: ?> —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($post->ai_overview): ?>
                                <span class="badge bg-info text-dark"><i class="bi bi-robot me-1"></i>Yes</span>
                            <?php else: ?>
                                <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="text-muted small"><?php echo e(Str::limit($post->notes, 40) ?: '—'); ?></span></td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-outline-primary btn-edit"
                                data-id="<?php echo e($post->id); ?>"
                                data-title="<?php echo e($post->title); ?>"
                                data-url="<?php echo e($post->url); ?>"
                                data-publish_date="<?php echo e($post->publish_date); ?>"
                                data-month="<?php echo e($post->month); ?>"
                                data-year="<?php echo e($post->year); ?>"
                                data-views="<?php echo e($post->views); ?>"
                                data-rank="<?php echo e($post->rank); ?>"
                                data-ai_overview="<?php echo e($post->ai_overview); ?>"
                                data-keywords="<?php echo e($post->keywords); ?>"
                                data-notes="<?php echo e($post->notes); ?>"
                                data-bs-toggle="modal" data-bs-target="#editModal">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger btn-delete"
                                data-id="<?php echo e($post->id); ?>"
                                data-title="<?php echo e($post->title); ?>"
                                data-bs-toggle="modal" data-bs-target="#deleteModal">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            No blog posts found. <a href="#" data-bs-toggle="modal" data-bs-target="#addModal">Add the first one.</a>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if($posts->hasPages()): ?>
    <div class="card-footer bg-white py-2">
        <?php echo e($posts->links()); ?>

    </div>
    <?php endif; ?>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add Blog Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?php echo e(route('blogs.store')); ?>" method="POST">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-medium">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required placeholder="Blog post title">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-medium">URL</label>
                            <input type="url" name="url" class="form-control" placeholder="https://...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Publish Date</label>
                            <input type="date" name="publish_date" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Month</label>
                            <select name="month" class="form-select">
                                <option value="">— Month —</option>
                                <?php $__currentLoopData = range(1,12); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($m); ?>"><?php echo e(date('F', mktime(0,0,0,$m,1))); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Year</label>
                            <select name="year" class="form-select">
                                <option value="">— Year —</option>
                                <?php $__currentLoopData = range(now()->year, now()->year - 5); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $y): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($y); ?>" <?php echo e($y == now()->year ? 'selected' : ''); ?>><?php echo e($y); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Views</label>
                            <input type="number" name="views" class="form-control" value="0" min="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Rank</label>
                            <input type="number" name="rank" class="form-control" value="0" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Keywords</label>
                            <input type="text" name="keywords" class="form-control" placeholder="keyword1, keyword2">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">AI Overview</label>
                            <input type="text" name="ai_overview" class="form-control" placeholder="AI overview snippet...">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Internal notes..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save</button>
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
                <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Blog Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editForm" method="POST">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-medium">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="edit_title" class="form-control" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-medium">URL</label>
                            <input type="url" name="url" id="edit_url" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Publish Date</label>
                            <input type="date" name="publish_date" id="edit_publish_date" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Month</label>
                            <select name="month" id="edit_month" class="form-select">
                                <option value="">— Month —</option>
                                <?php $__currentLoopData = range(1,12); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($m); ?>"><?php echo e(date('F', mktime(0,0,0,$m,1))); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Year</label>
                            <select name="year" id="edit_year" class="form-select">
                                <option value="">— Year —</option>
                                <?php $__currentLoopData = range(now()->year, now()->year - 5); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $y): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($y); ?>"><?php echo e($y); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Views</label>
                            <input type="number" name="views" id="edit_views" class="form-control" min="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Rank</label>
                            <input type="number" name="rank" id="edit_rank" class="form-control" min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Keywords</label>
                            <input type="text" name="keywords" id="edit_keywords" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">AI Overview</label>
                            <input type="text" name="ai_overview" id="edit_ai_overview" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Notes</label>
                            <textarea name="notes" id="edit_notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-danger"><i class="bi bi-trash me-2"></i>Delete Blog Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete <strong id="delete_title"></strong>? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="deleteForm" method="POST">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('DELETE'); ?>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i>Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Import Modal -->
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-upload me-2"></i>Import CSV</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?php echo e(route('blogs.import')); ?>" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <p class="text-muted small">CSV columns: <code>id, title, url, publish_date, month, year, views, rank, ai_overview, keywords, notes</code></p>
                    <input type="file" name="csv_file" class="form-control" accept=".csv,.txt" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i>Import</button>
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
        document.getElementById('editForm').action = '/blogs/' + d.id;
        document.getElementById('edit_title').value = d.title;
        document.getElementById('edit_url').value = d.url;
        document.getElementById('edit_publish_date').value = d.publish_date;
        document.getElementById('edit_month').value = d.month;
        document.getElementById('edit_year').value = d.year;
        document.getElementById('edit_views').value = d.views;
        document.getElementById('edit_rank').value = d.rank;
        document.getElementById('edit_ai_overview').value = d.ai_overview;
        document.getElementById('edit_keywords').value = d.keywords;
        document.getElementById('edit_notes').value = d.notes;
    });
});

document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('delete_title').textContent = this.dataset.title;
        document.getElementById('deleteForm').action = '/blogs/' + this.dataset.id;
    });
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/user/marketing-reports/laravel/resources/views/blogs/index.blade.php ENDPATH**/ ?>