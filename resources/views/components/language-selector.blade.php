<div class="dropdown">
    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" id="languageDropdown"
        data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fas fa-globe me-2"></i>
        {{ getLanguageName() }}
    </button>
    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="languageDropdown">
        <li>
            <h6 class="dropdown-header">
                <i class="fas fa-language"></i> {{ __('messages.select_language') }}
            </h6>
        </li>
        <li>
            <a class="dropdown-item {{ getCurrentLanguage() === 'fr' ? 'active' : '' }}" 
               href="{{ route('language.change', 'fr') }}">
                <img src="https://flagcdn.com/16x12/fr.png" alt="FR" class="me-2"> Français
            </a>
        </li>
        <li>
            <a class="dropdown-item {{ getCurrentLanguage() === 'ar' ? 'active' : '' }}" 
               href="{{ route('language.change', 'ar') }}">
                <img src="https://flagcdn.com/16x12/sa.png" alt="AR" class="me-2"> العربية
            </a>
        </li>
    </ul>
</div>