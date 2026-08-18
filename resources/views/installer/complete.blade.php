@extends('installer.layout')
@section('title', 'Installation Complete')
@section('step-title', 'Installation Complete!')
@section('step1-class', 'done')
@section('step2-class', 'done')
@section('step3-class', 'done')
@section('step4-class', 'done')
@section('step5-class', 'done')
@section('content')

    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 rounded-circle mb-3" style="width: 80px; height: 80px;">
            <i class="bi bi-check-circle-fill text-success" style="font-size: 2.5rem;"></i>
        </div>
        <h4 class="fw-bold">Installation Successful!</h4>
        <p class="text-muted">ICT Asset Management has been installed and configured.</p>
    </div>

    {{-- Storage Symlink Status --}}
    @php
        $symlinkOk = file_exists(public_path('storage')) && is_link(public_path('storage'));
    @endphp
    @if(! $symlinkOk)
    <div class="alert alert-warning border-0 mb-4 py-3 small" role="alert">
        <div class="d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-triangle-fill text-warning mt-1 flex-shrink-0"></i>
            <div>
                <strong>Storage symlink not found.</strong>
                Images and uploaded files may not display until you run:<br>
                <code class="bg-white px-2 py-1 rounded d-inline-block mt-1">php artisan storage:link --force</code><br>
                <span class="text-muted mt-1 d-block">On shared nginx hosts, see <code>docs/nginx.conf</code> for the <code>alias</code> directive fix.</span>
            </div>
        </div>
    </div>
    @else
    <div class="alert alert-success border-0 mb-4 py-2 small d-flex align-items-center gap-2" role="alert">
        <i class="bi bi-link-45deg flex-shrink-0"></i>
        <span><strong>Storage symlink is active.</strong> Uploaded files and images will display correctly.</span>
    </div>
    @endif

    <div class="card bg-light border-0 mb-4">
        <div class="card-body py-3">
            <h6 class="fw-semibold mb-2"><i class="bi bi-shield-check me-1"></i>Security Recommendations</h6>
            <ul class="small text-muted mb-0" style="padding-left: 1.2rem;">
                <li>Set <code>APP_DEBUG=false</code> in production</li>
                <li>Configure your web server to point the document root to the <code>public/</code> directory</li>
                <li>Run <code>php artisan storage:link --force</code> on the live server after deployment</li>
                <li>Set up SSL/HTTPS for secure access</li>
                <li>Configure email settings for notifications</li>
                <li>Set up scheduled tasks for automated maintenance</li>
            </ul>
        </div>
    </div>

    <div class="card bg-light border-0 mb-4">
        <div class="card-body py-3">
            <h6 class="fw-semibold mb-2"><i class="bi bi-hdd-rack me-1"></i>Panel-Specific Configuration</h6>
            <div class="accordion accordion-flush" id="panelAccordion">
                <div class="accordion-item bg-transparent border-0">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed bg-transparent p-1 small fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#cpanelGuide">
                            cPanel Setup
                        </button>
                    </h2>
                    <div id="cpanelGuide" class="accordion-collapse collapse" data-bs-parent="#panelAccordion">
                        <div class="small text-muted py-2" style="font-size: 12px;">
                            <ol class="mb-0" style="padding-left: 1.2rem;">
                                <li>In cPanel, go to <strong>Domains</strong> or <strong>Addon Domains</strong></li>
                                <li>Set Document Root to <code>public_html/your-app/public</code></li>
                                <li>Or create an <code>.htaccess</code> in root to redirect to <code>public/</code></li>
                                <li>Set up a Cron Job: <code>* * * * * cd /home/user/public_html/your-app && php artisan schedule:run >> /dev/null 2>&1</code></li>
                                <li>Use "Select PHP Version" to ensure PHP 8.2+ with required extensions</li>
                            </ol>
                        </div>
                    </div>
                </div>
                <div class="accordion-item bg-transparent border-0">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed bg-transparent p-1 small fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#cloudpanelGuide">
                            CloudPanel Setup
                        </button>
                    </h2>
                    <div id="cloudpanelGuide" class="accordion-collapse collapse" data-bs-parent="#panelAccordion">
                        <div class="small text-muted py-2" style="font-size: 12px;">
                            <ol class="mb-0" style="padding-left: 1.2rem;">
                                <li>Create a new PHP site in CloudPanel with PHP 8.2+</li>
                                <li>Set Root Directory to <code>/htdocs/your-app/public</code></li>
                                <li>CloudPanel auto-configures Nginx; just ensure the root points to <code>public/</code></li>
                                <li>Database credentials are in <strong>Site → Databases</strong> tab</li>
                                <li>Add cron via <strong>Site → Cron Jobs</strong>: <code>* * * * * cd /home/user/htdocs/your-app && php8.2 artisan schedule:run</code></li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <a href="{{ url('/login') }}" class="btn btn-primary w-100">
        <i class="bi bi-box-arrow-in-right me-1"></i>Go to Login
    </a>

@endsection
