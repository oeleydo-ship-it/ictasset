<div class="d-flex justify-content-center mb-4">
    <div class="saas-billing-toggle" role="group" aria-label="Billing cycle">
        <button type="button" class="saas-billing-btn active" data-billing-toggle="monthly">
            {{ $monthlyLabel ?? 'Monthly' }}
        </button>
        <button type="button" class="saas-billing-btn" data-billing-toggle="yearly">
            {{ $yearlyLabel ?? 'Yearly' }}
            @if(! empty($yearlyBadge))
                <span class="ms-1 badge" style="background-color:#ecfdf5; color:#059669; border:1px solid #a7f3d0;">{{ $yearlyBadge }}</span>
            @endif
        </button>
    </div>
</div>

<div class="row g-4 justify-content-center">
    @forelse($plans as $plan)
        <div class="col-md-6 col-lg-4">
            <div class="saas-plan-card {{ $plan->is_featured ? 'is-featured' : '' }}">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h3 class="h5 fw-bold mb-1" style="color: var(--saas-ink);">{{ $plan->name }}</h3>
                        <p class="small mb-0" style="color: var(--saas-muted);">{{ $plan->description }}</p>
                    </div>
                    @if($plan->is_featured)
                        <span class="saas-plan-badge">Popular</span>
                    @endif
                </div>

                <div class="my-3 pb-3" style="border-bottom: 1px solid var(--saas-border);">
                    <div class="d-flex align-items-baseline gap-1">
                        <span class="fs-5 fw-bold" style="color: var(--saas-muted);">{{ $plan->currency }}</span>
                        <span
                            class="saas-plan-price"
                            data-plan-price
                            data-monthly="{{ number_format((float) $plan->price_monthly, 0) }}"
                            data-yearly="{{ number_format((float) $plan->price_yearly, 0) }}"
                        >{{ number_format((float) $plan->price_monthly, 0) }}</span>
                        <span class="small" style="color: var(--saas-muted);" data-plan-period>/month</span>
                    </div>
                    <div class="small mt-2 d-flex flex-wrap gap-3" style="color: var(--saas-text);">
                        <span><i class="bi bi-people me-1"></i>{{ $plan->max_users ? number_format($plan->max_users) . ' users' : 'Unlimited users' }}</span>
                        <span><i class="bi bi-laptop me-1"></i>{{ $plan->max_assets ? number_format($plan->max_assets) . ' assets' : 'Unlimited assets' }}</span>
                    </div>
                    @if((int) $plan->trial_days > 0)
                        <div class="small mt-2 fw-semibold" style="color: var(--saas-success);">
                            <i class="bi bi-check2-circle me-1"></i>{{ $plan->trial_days }}-day free trial included
                        </div>
                    @endif
                </div>

                <ul class="saas-checklist mb-4 flex-grow-1">
                    @foreach($plan->features ?? [] as $feature)
                        <li><i class="bi bi-check-circle-fill"></i><span>{{ $feature }}</span></li>
                    @endforeach
                </ul>

                @if(\App\Models\PlatformSetting::registrationEnabled())
                    <a href="{{ route('register', ['plan' => $plan->id]) }}"
                       class="btn w-100 {{ $plan->is_featured ? 'saas-btn-primary' : 'saas-btn-outline' }}">
                        {{ $plan->is_free ? 'Start free' : 'Choose ' . $plan->name }}
                    </a>
                @else
                    <a href="{{ route('saas.contact') }}"
                       class="btn w-100 {{ $plan->is_featured ? 'saas-btn-primary' : 'saas-btn-outline' }}">
                        Request {{ $plan->name }}
                    </a>
                @endif
            </div>
        </div>
    @empty
        <div class="col-lg-8">
            <div class="saas-card text-center py-5">
                <i class="bi bi-layers fs-2 mb-2 d-block" style="color: var(--saas-muted);"></i>
                <p class="mb-0" style="color: var(--saas-muted);">Plans will appear here once published in Superadmin.</p>
            </div>
        </div>
    @endforelse
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const buttons = document.querySelectorAll('[data-billing-toggle]');
                if (!buttons.length) return;

                function setCycle(cycle) {
                    buttons.forEach(function (btn) {
                        btn.classList.toggle('active', btn.getAttribute('data-billing-toggle') === cycle);
                    });
                    document.querySelectorAll('[data-plan-price]').forEach(function (el) {
                        el.textContent = el.getAttribute('data-' + cycle) || '0';
                    });
                    document.querySelectorAll('[data-plan-period]').forEach(function (el) {
                        el.textContent = cycle === 'yearly' ? '/year' : '/month';
                    });
                }

                buttons.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        setCycle(btn.getAttribute('data-billing-toggle'));
                    });
                });
            });
        </script>
    @endpush
@endonce
