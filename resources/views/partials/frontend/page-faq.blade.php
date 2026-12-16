{{-- A page's question block from FAQ records (answers are sanitized when saved). Needs $faqs and $accordionId. --}}
@foreach ($faqs as $faq)
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button{{ $loop->first ? '' : ' collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $accordionId }}{{ $loop->index }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}">{{ $faq->question }}</button></h3>
            <div id="{{ $accordionId }}{{ $loop->index }}" class="accordion-collapse collapse{{ $loop->first ? ' show' : '' }}" data-bs-parent="#{{ $accordionId }}"><div class="accordion-body">{!! $faq->answer !!}</div></div>
          </div>
@endforeach
