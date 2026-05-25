<form method="GET" action="" class="d-flex align-items-center gap-2 flex-wrap">
    <select name="month" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
        <option value="">All Months</option>
        <?php $__currentLoopData = range(1,12); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($m); ?>" <?php echo e((request('month') == $m) ? 'selected' : ''); ?>>
                <?php echo e(date('F', mktime(0,0,0,$m,1))); ?>

            </option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <select name="year" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
        <option value="">All Years</option>
        <?php $__currentLoopData = range(now()->year, now()->year - 5); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $y): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($y); ?>" <?php echo e((request('year') == $y) ? 'selected' : ''); ?>><?php echo e($y); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <?php if(request('month') || request('year')): ?>
        <a href="<?php echo e(url()->current()); ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-x-circle"></i> Clear
        </a>
    <?php endif; ?>
</form>
<?php /**PATH /home/user/marketing-reports/laravel/resources/views/components/month-year-filter.blade.php ENDPATH**/ ?>