@extends('adminlte::page')

@section('title', 'กำลังทำข้อสอบ')

@section('meta_tags')
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="google" content="notranslate">
    <meta name="robots" content="notranslate">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name', 'STC Exam') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="format-detection" content="telephone=no">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicons/apple-icon-180x180.png') }}">
    <link rel="manifest" href="{{ asset('favicons/manifest.json') }}">
@stop

@section('content_header')
    <div class="d-flex flex-wrap justify-content-between align-items-center">
        <h5 class="text-muted mt-1 mb-1">{{ $exam->title }} ({{ $exam->subject->code }})</h5>
        <div id="saveStatusIndicator" class="text-xs font-weight-bold text-success mb-1" style="transition: color 0.3s;">
            <i class="fas fa-check-circle mr-1"></i> <span id="saveStatusText">บันทึกคำตอบอัตโนมัติแล้ว</span>
        </div>
    </div>
@stop

@section('content')
@php
    $sections = $questions->groupBy('exam_section_id');
    $sectionIds = $sections->keys()->toArray();
    $sectionCount = count($sectionIds);
    $hasSections = $sectionCount > 1 || ($sectionCount === 1 && $sectionIds[0] !== null);
@endphp

{{-- ===== REVOKED ELIGIBILITY FULLSCREEN OVERLAY ===== --}}
<div id="revokedEligibilityOverlay" class="d-none" style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(15, 23, 42, 0.96); z-index: 999999; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(8px); padding: 20px;">
    <div class="card shadow-lg border-danger text-center p-4 p-md-5" style="max-width: 520px; border-radius: 16px; border-width: 2px; background: #ffffff;">
        <div class="mb-3">
            <div class="mx-auto text-danger rounded-circle d-flex align-items-center justify-content-center" style="width: 84px; height: 84px; background-color: #fee2e2;">
                <i class="fas fa-ban fa-3x text-danger"></i>
            </div>
        </div>
        <h3 class="font-weight-bold text-dark mb-2">คุณถูกระงับสิทธิ์การเข้าสอบ!</h3>
        <div class="alert alert-danger py-2 px-3 mb-3 text-left font-weight-bold" style="font-size: 0.95rem; border-radius: 8px;">
            <i class="fas fa-exclamation-circle mr-1"></i> สาเหตุ: <span id="revokedReasonText">ระงับสิทธิ์สอบ (ติดต่อฝ่ายการเงิน/ทะเบียน)</span>
        </div>
        <p class="text-secondary mb-4" style="font-size: 0.95rem; line-height: 1.6;">
            ระบบได้ทำการปิดสิทธิ์และระงับการทำข้อสอบชุดนี้ของคุณเรียบร้อยแล้ว ไม่สามารถเลือกคำตอบ บันทึก หรือส่งข้อสอบได้อีกต่อไป กรุณาติดต่ออาจารย์ผู้สอนหรือฝ่ายการเงิน/ทะเบียน
        </p>
        <a href="{{ route('student.dashboard') }}" class="btn btn-danger btn-lg font-weight-bold px-4 shadow-sm" style="border-radius: 8px;">
            <i class="fas fa-arrow-left mr-2"></i> กลับสู่หน้าหลักนักศึกษา
        </a>
    </div>
</div>

<form id="examForm" class="notranslate" translate="no" action="{{ route('student.exam.submit', $attempt->id) }}" method="post">
    @csrf

    <div class="row">
    {{-- ===== LEFT: Questions Column ===== --}}
    <div class="col-md-9 order-2 order-md-1">

    @if($hasSections)
    {{-- ===== SECTION-BY-SECTION MODE ===== --}}
    <div class="card shadow-sm border-0 mb-4 bg-white" style="border-radius: 12px;">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                <div class="d-flex flex-wrap align-items-center section-tabs-container">
                    @foreach($sections as $sId => $sQuestions)
                    @php
                        $sIndex  = array_search($sId, $sectionIds);
                        $sFirst  = $sQuestions->first();
                        $sTitle  = $sFirst && $sFirst->examSection ? $sFirst->examSection->title : 'ตอนที่ ' . ($sIndex + 1);
                        $sCount  = $sQuestions->count();
                    @endphp
                    <button type="button"
                            class="btn btn-sm btn-section-tab {{ $sIndex === 0 ? 'btn-primary' : 'btn-outline-secondary bg-white' }} font-weight-bold px-3 py-2 mr-2 mb-1 shadow-xs"
                            data-section-index="{{ $sIndex }}"
                            style="border-radius: 8px;">
                        <i class="fas fa-layer-group mr-1"></i> {{ $sTitle }}
                        <span class="badge {{ $sIndex === 0 ? 'badge-light text-primary' : 'badge-secondary' }} ml-1">{{ $sCount }} ข้อ</span>
                    </button>
                    @endforeach
                </div>
                <div class="text-right">
                    <small class="text-muted font-weight-bold" id="section-progress-label">ตอนที่ 1 / {{ $sectionCount }}</small>
                    <small class="text-primary font-weight-bold ml-1" id="section-progress-pct">0%</small>
                </div>
            </div>
            <div class="progress" style="height:6px; border-radius:4px;">
                <div class="progress-bar bg-info" id="section-progress-fill" style="width:0%; transition: width 0.4s ease;"></div>
            </div>
        </div>
    </div>

    @foreach($sections as $sectId => $sectQuestions)
    @php
        $sectionIndex  = array_search($sectId, $sectionIds);
        $firstQ        = $sectQuestions->first();
        $sectTitle     = $firstQ && $firstQ->examSection ? $firstQ->examSection->title : 'ตอนที่ ' . ($sectionIndex + 1);
        $sectInstr     = $firstQ && $firstQ->examSection ? $firstQ->examSection->instruction : '';
        $isLast        = $sectionIndex === $sectionCount - 1;
        $isFirst       = $sectionIndex === 0;
    @endphp
    <div class="exam-section-panel {{ $isFirst ? '' : 'd-none' }}"
         data-section-index="{{ $sectionIndex }}"
         data-section-id="{{ $sectId ?? 'null' }}"
         data-section-title="{{ $sectTitle }}"
         data-is-last="{{ $isLast ? '1' : '0' }}">

        {{-- Section header --}}
        <div class="mb-4 pl-3" style="border-left: 4px solid #17a2b8;">
            <h5 class="font-weight-bold mb-1 text-dark">{{ $sectTitle }}</h5>
            @if($sectInstr)
            <p class="text-xs mb-0 text-muted">{{ $sectInstr }}</p>
            @endif
        </div>

        {{-- Questions --}}
        @foreach($sectQuestions as $question)
        @php
            $overallIndex  = $questions->search(fn($q) => $q->id === $question->id);
            $savedChoiceId = $savedAnswers[$question->id] ?? null;
        @endphp
        <div class="card card-outline card-primary shadow-sm mb-3 question-card" id="question-{{ $question->id }}">
            <div class="card-header bg-light py-2">
                <h6 class="card-title font-weight-bold text-dark mb-0">ข้อที่ {{ $overallIndex + 1 }}</h6>
            </div>
            <div class="card-body py-3">
                <div class="font-weight-bold text-dark mb-3" style="font-size:0.97rem;line-height:1.6;">{!! $question->question_text !!}</div>

                @if($question->type === 'essay')
                <div class="form-group">
                    <label class="font-weight-bold text-dark text-sm">พิมพ์คำตอบของคุณด้านล่าง <span class="text-danger">*</span></label>
                    <textarea name="text_answers[{{ $question->id }}]"
                              data-question-id="{{ $question->id }}"
                              class="form-control exam-textarea"
                              rows="4"
                              placeholder="กรอกคำตอบของคุณที่นี่..."
                              style="font-size:16px;padding:9px 12px;border-radius:8px;">{{ $savedTextAnswers[$question->id] ?? '' }}</textarea>
                </div>
                @else
                <div class="row">
                    @foreach($question->choices as $choiceIndex => $choice)
                    <div class="col-12 mb-2">
                        <div class="custom-control custom-radio p-2 border rounded choice-box {{ $savedChoiceId == $choice->id ? 'choice-selected border-primary bg-primary-light' : 'border-secondary-light bg-light' }}" style="cursor:pointer;">
                            <input type="radio" id="choice_{{ $choice->id }}" name="answers[{{ $question->id }}]"
                                   value="{{ $choice->id }}" data-question-id="{{ $question->id }}"
                                   class="custom-control-input exam-radio"
                                   {{ $savedChoiceId == $choice->id ? 'checked' : '' }}>
                            <label class="custom-control-label text-dark w-100 pl-2" style="cursor:pointer;font-size:0.9rem;" for="choice_{{ $choice->id }}">
                                <span class="mr-2">{{ chr(65 + $choiceIndex) }}.</span>
                                {!! $choice->choice_text !!}
                                @if($choice->choice_image)
                                <div class="choice-image-container mt-2">
                                    <img src="{{ asset($choice->choice_image) }}" class="img-fluid img-thumbnail" style="max-height:150px;border-radius:8px;">
                                </div>
                                @endif
                            </label>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
        @endforeach

        {{-- Section footer action --}}
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center mt-4 mb-5 pt-3 border-top gap-2">
            <div class="mb-2 mb-sm-0 w-100 w-sm-auto text-left">
                @if(!$isFirst)
                <button type="button" class="btn btn-outline-secondary btn-prev-section font-weight-bold px-4 py-2 shadow-xs"
                        data-target-index="{{ $sectionIndex - 1 }}"
                        style="border-radius: 8px;">
                    <i class="fas fa-arrow-left mr-2"></i> ย้อนกลับไปตอนก่อนหน้า
                </button>
                @endif
            </div>

            <div class="w-100 w-sm-auto text-right">
                @if(!$isLast)
                <button type="button" class="btn btn-primary btn-next-section font-weight-bold px-5 py-2 shadow-sm"
                        data-target-index="{{ $sectionIndex + 1 }}"
                        style="border-radius: 8px;">
                    ทำตอนถัดไป <i class="fas fa-arrow-right ml-2"></i>
                </button>
                @else
                <button type="submit" class="btn btn-success font-weight-bold px-5 py-2 shadow-sm"
                        style="border-radius: 8px;">
                    <i class="fas fa-paper-plane mr-2"></i> ส่งข้อสอบ
                </button>
                @endif
            </div>
        </div>
    </div>
    @endforeach

    @else
    {{-- ===== SINGLE PAGE MODE (no sections) ===== --}}
    @foreach($questions as $index => $question)
    @php $savedChoiceId = $savedAnswers[$question->id] ?? null; @endphp
    <div class="card card-outline card-primary shadow-sm mb-3 question-card" id="question-{{ $question->id }}">
        <div class="card-header bg-light py-2">
            <h6 class="card-title font-weight-bold text-dark mb-0">ข้อที่ {{ $index + 1 }}</h6>
            <div class="card-tools">
                <span class="badge badge-primary px-2 py-1">{{ $question->score }} คะแนน</span>
            </div>
        </div>
        <div class="card-body py-3">
            <div class="font-weight-bold text-dark mb-3" style="font-size:0.97rem;line-height:1.6;">{!! $question->question_text !!}</div>

            @if($question->type === 'essay')
            <div class="form-group">
                <label class="font-weight-bold text-dark text-sm">พิมพ์คำตอบของคุณด้านล่าง <span class="text-danger">*</span></label>
                <textarea name="text_answers[{{ $question->id }}]"
                          data-question-id="{{ $question->id }}"
                          class="form-control exam-textarea"
                          rows="4"
                          placeholder="กรอกคำตอบของคุณที่นี่..."
                          style="font-size:16px;padding:9px 12px;border-radius:8px;">{{ $savedTextAnswers[$question->id] ?? '' }}</textarea>
            </div>
            @else
            <div class="row">
                @foreach($question->choices as $choiceIndex => $choice)
                <div class="col-12 mb-2">
                    <div class="custom-control custom-radio p-2 border rounded choice-box {{ $savedChoiceId == $choice->id ? 'choice-selected border-primary bg-primary-light' : 'border-secondary-light bg-light' }}" style="cursor:pointer;">
                        <input type="radio" id="choice_{{ $choice->id }}" name="answers[{{ $question->id }}]"
                               value="{{ $choice->id }}" data-question-id="{{ $question->id }}"
                               class="custom-control-input exam-radio"
                               {{ $savedChoiceId == $choice->id ? 'checked' : '' }}>
                        <label class="custom-control-label text-dark w-100 pl-2" style="cursor:pointer;font-size:0.9rem;" for="choice_{{ $choice->id }}">
                            <span class="mr-2">{{ chr(65 + $choiceIndex) }}.</span>
                            {!! $choice->choice_text !!}
                            @if($choice->choice_image)
                            <div class="choice-image-container mt-2">
                                <img src="{{ asset($choice->choice_image) }}" class="img-fluid img-thumbnail" style="max-height:150px;border-radius:8px;">
                            </div>
                            @endif
                        </label>
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
    @endforeach
    <div class="card bg-light shadow-sm mb-5 text-center py-4">
        <h5 class="font-weight-bold text-dark mb-3">เมื่อตรวจสอบความถูกต้องครบถ้วนแล้ว กรุณากดปุ่มส่งข้อสอบ</h5>
        <button type="submit" class="btn btn-primary btn-lg font-weight-bold shadow px-5">
            <i class="fas fa-paper-plane mr-2"></i> ส่งข้อสอบ
        </button>
    </div>
    @endif

    </div>{{-- end col-md-9 --}}

    {{-- ===== RIGHT: Navigator Sidebar ===== --}}
    <div class="col-md-3 navigator-column order-1 order-md-2">
        <div class="card card-outline card-primary shadow-sm navigator-card">
            <!-- Desktop header -->
            <div class="card-header bg-dark text-center py-3 d-none d-md-block">
                <h5 class="font-weight-bold text-white mb-0"><i class="fas fa-th mr-2"></i>ตัวนำทางข้อสอบ</h5>
            </div>

            <!-- Mobile toggle strip -->
            <div class="d-flex d-md-none align-items-center justify-content-between px-3 py-1 mobile-nav-toggle-bar" id="mobileNavToggle" style="cursor:pointer; border-bottom: 1px solid #e9ecef; user-select:none;">
                <span class="text-xs font-weight-bold text-dark">
                    <i class="fas fa-th-large text-info mr-1" style="font-size:11px;"></i> ตัวนำทาง
                </span>
                <i class="fas fa-chevron-down text-muted mobile-nav-chevron" style="font-size:11px; transition: transform 0.25s;"></i>
            </div>

            <div class="card-body p-2 p-md-3" id="mobileNavBody">
                <p class="text-xs text-muted mb-3 text-center d-none d-md-block">คลิกตัวเลขเพื่อเลื่อนไปยังข้อนั้นๆ</p>

                @php $navGrouped = $questions->groupBy('exam_section_id'); @endphp
                @foreach($navGrouped as $nSectId => $nSectQuestions)
                @php
                    $nFirst = $nSectQuestions->first();
                    $nTitle = $nFirst && $nFirst->examSection ? $nFirst->examSection->title : 'ไม่มีกลุ่มตอน';
                    $nIndex = array_search($nSectId, $sectionIds);
                @endphp
                <div class="mt-2 mb-1 font-weight-bold text-dark text-xs nav-section-group"
                     data-nav-section-index="{{ $nIndex }}"
                     style="cursor: pointer;"
                     title="คลิกเพื่อสลับไปยังตอนนี้">
                    <i class="fas fa-layer-group text-info mr-1"></i> {{ $nTitle }}
                </div>
                <div class="nav-buttons-container mb-2 nav-section-btns"
                     data-nav-section-index="{{ $nIndex }}">
                    @foreach($nSectQuestions as $q)
                    @php
                        $qi = $questions->search(fn($x) => $x->id === $q->id);
                        $qAnswered = isset($savedAnswers[$q->id]) || isset($savedTextAnswers[$q->id]);
                    @endphp
                    <a href="#question-{{ $q->id }}" id="nav-btn-{{ $q->id }}"
                       class="nav-grid-btn {{ $qAnswered ? 'answered' : '' }}">
                        {{ $qi + 1 }}
                    </a>
                    @endforeach
                </div>
                @endforeach

                <div class="navigator-legend-and-action d-none d-md-block">
                    <hr class="my-3">
                    <div class="d-flex justify-content-between text-xs text-muted px-2 mb-3">
                        <div><span class="d-inline-block rounded-circle bg-success mr-1" style="width:8px;height:8px;"></span> ตอบแล้ว</div>
                        <div><span class="d-inline-block rounded-circle bg-light border mr-1" style="width:8px;height:8px;"></span> ยังไม่ตอบ</div>
                        <div><span class="d-inline-block rounded-circle bg-primary-light border border-primary mr-1" style="width:8px;height:8px;"></span> กำลังดู</div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block font-weight-bold shadow-sm py-2">
                        <i class="fas fa-paper-plane mr-2"></i>ส่งข้อสอบ
                    </button>
                </div>
            </div>
        </div>
    </div>{{-- end col-md-3 --}}

    </div>{{-- end row --}}
</form>
@stop


@section('css')
    <style>
        /* Prevent text selection and mobile viewport zooming during exam */
        html, body {
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
            touch-action: pan-x pan-y;
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
            overscroll-behavior-y: none !important;
            overscroll-behavior: none !important;
            -webkit-overflow-scrolling: touch;
        }

        /* Allow students to select and edit their own text inside essay textareas */
        .exam-textarea, textarea, input[type="text"] {
            -webkit-user-select: text !important;
            -moz-user-select: text !important;
            -ms-user-select: text !important;
            user-select: text !important;
        }

        /* Prevent iPadOS Safari from bounce-scrolling and revealing the URL bar */
        .wrapper, .content-wrapper, .main-header {
            overscroll-behavior-y: none !important;
            overscroll-behavior: none !important;
        }

        /* Prevent mobile browsers (iOS Safari) from zooming when focusing inputs/textareas */
        .exam-textarea,
        textarea,
        input,
        select,
        .form-control {
            font-size: 16px !important;
        }

        /* Hide main sidebar to maximize exam focus */
        .main-sidebar {
            display: none !important;
        }
        .content-wrapper {
            margin-left: 0 !important;
        }
        .main-header {
            margin-left: 0 !important;
        }
        .bg-primary-light {
            background-color: rgba(0, 123, 255, 0.08) !important;
        }
        .choice-selected {
            border-width: 2px !important;
        }
        .border-secondary-light {
            border-color: #e9ecef !important;
        }
        .gap-2 {
            gap: 0.5rem;
        }
        .choice-box:hover {
            border-color: #007bff !important;
        }

        /* Question Navigation Buttons styles */
        .nav-grid-btn {
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.9rem;
            margin: 4px;
            transition: all 0.2s ease-in-out;
            box-shadow: 0 2px 4px rgba(0,0,0,0.03);
            border: 1.5px solid #dee2e6;
            background-color: #fff;
            color: #495057;
            text-decoration: none !important;
        }
        .nav-grid-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.08);
            border-color: #007bff;
            color: #007bff;
        }
        .nav-grid-btn.answered {
            background-color: #28a745;
            border-color: #28a745;
            color: #fff;
        }
        .nav-grid-btn.answered:hover {
            background-color: #218838;
            border-color: #218838;
            color: #fff;
        }
        .nav-grid-btn.current-active {
            border-color: #007bff !important;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
            background-color: #e8f0fe;
            color: #007bff;
        }
        .nav-grid-btn.current-active.answered {
            background-color: #28a745;
            color: #fff;
            border-color: #007bff !important;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.35);
        }
        .nav-grid-btn.save-pending {
            border-color: #ffc107 !important;
            box-shadow: 0 0 0 2.5px rgba(255, 193, 7, 0.5) !important;
            position: relative;
        }
        .nav-grid-btn.save-pending::after {
            content: '';
            position: absolute;
            top: 2px;
            right: 2px;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background-color: #ff9800;
        }

        /* Responsive Layout Overrides */
        .nav-buttons-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            width: 100%;
        }

        @media (min-width: 768px) {
            .navigator-card {
                position: sticky;
                top: 75px;
                z-index: 10;
            }
        }

        @media (max-width: 767.98px) {
            /* Stick the entire navigator below the navbar */
            .navigator-column {
                position: sticky;
                top: 57px;
                z-index: 1020;
                padding: 0 !important;
                background-color: #fff;
                box-shadow: 0 4px 10px rgba(0,0,0,0.08);
                margin-bottom: 15px;
                /* Critical: constrain to screen width, never overflow */
                max-width: 100vw;
                overflow: hidden;
            }
            .navigator-card {
                border-top: none !important;
                border-radius: 0 !important;
                margin-bottom: 0 !important;
                box-shadow: none !important;
                border: none !important;
                background-color: transparent !important;
                overflow: hidden;
            }
            .navigator-card .card-body {
                padding: 2px 6px !important;
                overflow: hidden;
            }
            /* Section label on mobile: plain small text */
            .navigator-card .mt-2.mb-1 {
                display: block;
                font-size: 9px;
                color: #6c757d;
                padding: 1px 0;
                margin: 3px 0 1px 0;
                white-space: nowrap;
            }
            /* Wrap buttons into rows — no horizontal overflow */
            .nav-buttons-container {
                display: flex;
                flex-wrap: wrap;
                justify-content: flex-start;
                padding: 2px 0 4px;
                max-width: 100%;
                overflow: visible;
            }
            .nav-grid-btn {
                width: 26px;
                height: 26px;
                font-size: 0.7rem;
                margin: 2px;
                border-radius: 6px;
                flex-shrink: 0;
            }
            /* Collapsed state */
            #mobileNavBody.nav-collapsed {
                display: none !important;
            }
            .mobile-nav-chevron.rotated {
                transform: rotate(180deg);
            }
            /* Toggle bar hover */
            .mobile-nav-toggle-bar:active {
                background-color: #f8f9fa;
            }
        }        
    </style>
@stop

@section('js')
    <script>
        // Prevent browser auto-translation on root html & body elements
        document.documentElement.setAttribute('translate', 'no');
        document.documentElement.classList.add('notranslate');
        if (document.body) {
            document.body.setAttribute('translate', 'no');
            document.body.classList.add('notranslate');
        }

        $(document).ready(function() {
            // Mobile navigator collapse toggle
            var $navToggle = $('#mobileNavToggle');
            var $navBody   = $('#mobileNavBody');
            var $chevron   = $navToggle.find('.mobile-nav-chevron');

            // Start collapsed on mobile
            if (window.innerWidth < 768) {
                $navBody.addClass('nav-collapsed');
                $chevron.addClass('rotated');
            }

            $navToggle.on('click', function() {
                $navBody.toggleClass('nav-collapsed');
                $chevron.toggleClass('rotated');
            });

            // Auto-expand when a nav button is clicked (so user can see it)
            $(document).on('click', '.nav-grid-btn', function() {
                if (window.innerWidth < 768 && !$navBody.hasClass('nav-collapsed')) {
                    // Collapse after navigating so user sees the question
                    setTimeout(function() {
                        $navBody.addClass('nav-collapsed');
                        $chevron.addClass('rotated');
                    }, 400);
                }
            });

            // ====================================================
            // SECTION-BY-SECTION NAVIGATION
            // ====================================================
            var sectionCount = {{ $sectionCount ?? 1 }};
            var hasSections  = {{ ($hasSections ?? false) ? 'true' : 'false' }};
            var currentSectionIndex = 0;

            function updateSectionProgress(currentIndex) {
                var pct = Math.round(((currentIndex + 1) / sectionCount) * 100);
                $('#section-progress-fill').css('width', pct + '%');
                $('#section-progress-pct').text(pct + '%');
                $('#section-progress-label').text('ตอนที่ ' + (currentIndex + 1) + ' / ' + sectionCount);
            }

            function advanceToSection(targetIndex) {
                targetIndex = parseInt(targetIndex);
                if (isNaN(targetIndex) || targetIndex < 0 || targetIndex >= sectionCount) return;
                currentSectionIndex = targetIndex;

                // Hide all panels, show target
                var panels = $('.exam-section-panel');
                panels.addClass('d-none');
                var $targetPanel = panels.filter('[data-section-index="' + targetIndex + '"]');
                $targetPanel.removeClass('d-none');

                // Update section tabs styling
                $('.btn-section-tab').removeClass('btn-primary').addClass('btn-outline-secondary bg-white');
                $('.btn-section-tab .badge').removeClass('badge-light text-primary').addClass('badge-secondary');
                var $activeTab = $('.btn-section-tab[data-section-index="' + targetIndex + '"]');
                $activeTab.removeClass('btn-outline-secondary bg-white').addClass('btn-primary');
                $activeTab.find('.badge').removeClass('badge-secondary').addClass('badge-light text-primary');

                // Update progress bar
                updateSectionProgress(targetIndex);

                // Update ScrollSpy active question
                if (typeof updateActiveQuestionNav === 'function') {
                    updateActiveQuestionNav();
                }

                if (window.renderMath) {
                    window.renderMath($targetPanel[0]);
                }
            }

            // "ส่วนถัดไป" button click - immediately advance to next section without score modal
            $(document).on('click', '.btn-next-section', function() {
                var nextIndex = $(this).data('target-index');
                advanceToSection(nextIndex);
                $('html, body').animate({ scrollTop: 0 }, 300);
            });

            // "ย้อนกลับไปตอนก่อนหน้า" button click
            $(document).on('click', '.btn-prev-section', function() {
                var prevIndex = $(this).data('target-index');
                advanceToSection(prevIndex);
                $('html, body').animate({ scrollTop: 0 }, 300);
            });

            // Section tab button click
            $(document).on('click', '.btn-section-tab', function() {
                var targetIndex = $(this).data('section-index');
                advanceToSection(targetIndex);
                $('html, body').animate({ scrollTop: 0 }, 300);
            });

            // Navigator section group header click
            $(document).on('click', '.nav-section-group', function() {
                var targetIndex = $(this).data('nav-section-index');
                if (targetIndex !== undefined && targetIndex !== false) {
                    advanceToSection(targetIndex);
                    $('html, body').animate({ scrollTop: 0 }, 300);
                }
            });

            // Init progress on page load
            if (hasSections) {
                updateSectionProgress(0);
            }

            // Count down logic
            var timeRemaining = {{ $timeRemainingSeconds }};
            var countdownEl = $('#navbar-clock');

            function updateTimer() {
                if (isSubmitted) {
                    clearInterval(timerInterval);
                    return;
                }
                if (timeRemaining <= 0) {
                    clearInterval(timerInterval);
                    isSubmitted = true;
                    if (countdownEl.length) {
                        countdownEl.html('<i class="far fa-clock mr-1"></i> เวลาที่เหลือ 00:00');
                    }
                    var timeoutSubmitDone = false;
                    function triggerTimeoutSubmit() {
                        if (timeoutSubmitDone) return;
                        timeoutSubmitDone = true;
                        $('#examForm')[0].submit();
                    }
                    setTimeout(triggerTimeoutSubmit, 4000);
                    Swal.fire({
                        icon: 'warning',
                        title: 'หมดเวลาแล้ว!',
                        text: 'หมดเวลาทำข้อสอบแล้ว! ระบบกำลังส่งข้อสอบของคุณโดยอัตโนมัติ...',
                        confirmButtonText: 'ตกลง (ส่งข้อสอบทันที)',
                        timer: 3500,
                        timerProgressBar: true,
                        allowOutsideClick: false,
                        allowEscapeKey: false
                    }).then(() => {
                        triggerTimeoutSubmit();
                    });
                    return;
                }

                timeRemaining--;

                var minutes = Math.floor(timeRemaining / 60);
                var seconds = timeRemaining % 60;

                minutes = minutes < 10 ? '0' + minutes : minutes;
                seconds = seconds < 10 ? '0' + seconds : seconds;

                if (countdownEl.length) {
                    countdownEl.html('<i class="far fa-clock mr-1"></i> เวลาที่เหลือ ' + minutes + ':' + seconds);
                    
                    // Warning when less than 2 minutes (120 seconds)
                    if (timeRemaining < 120) {
                        countdownEl.removeClass('text-white').addClass('text-danger');
                        // Simple flash effect
                        countdownEl.fadeOut(500).fadeIn(500);
                    }
                }
            }

            // Init and start timer
            updateTimer();
            var timerInterval = setInterval(updateTimer, 1000);

            // ====================================================
            // REVOKED EXAM ELIGIBILITY HANDLER & HEARTBEAT
            // ====================================================
            var isRevoked = false;

            function showRevokedEligibility(reason) {
                if (isRevoked) return;
                isRevoked = true;
                isSubmitted = true; // Prevent anti-cheat focus escapes or timeout auto-submit

                if (typeof timerInterval !== 'undefined') {
                    clearInterval(timerInterval);
                }
                if (typeof heartbeatTimeout !== 'undefined' && heartbeatTimeout) {
                    clearTimeout(heartbeatTimeout);
                }
                if (typeof heartbeatInterval !== 'undefined') {
                    clearInterval(heartbeatInterval);
                }

                // Exit fullscreen if active
                if (document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement) {
                    if (document.exitFullscreen) {
                        document.exitFullscreen().catch(function() {});
                    } else if (document.webkitExitFullscreen) {
                        document.webkitExitFullscreen();
                    }
                }

                // Lock and disable all exam inputs and submission
                $('input, textarea, button, select').prop('disabled', true);
                $('.choice-box').css('pointer-events', 'none').css('opacity', '0.5');
                $('#examForm').off('submit').on('submit', function(e) { e.preventDefault(); return false; });

                var displayReason = reason || 'ระงับสิทธิ์สอบระดับผู้ใช้งาน (ติดต่อฝ่ายการเงิน/ทะเบียน)';
                $('#revokedReasonText').text(displayReason);
                $('#revokedEligibilityOverlay').removeClass('d-none').css('display', 'flex');

                // Display modal notice
                Swal.fire({
                    icon: 'error',
                    title: 'คุณถูกระงับสิทธิ์การสอบ!',
                    html: '<div class="text-left py-2 px-3 mb-3 font-weight-bold text-danger" style="background:#fee2e2; border:1px solid #f87171; border-radius:8px;"><i class="fas fa-ban mr-1"></i> สาเหตุ: ' + $('<div>').text(displayReason).html() + '</div><p class="text-muted text-sm mb-0">ระบบได้ทำการปิดสิทธิ์และระงับการทำข้อสอบของคุณในวิชานี้ทันที กรุณาติดต่ออาจารย์ผู้สอนหรือฝ่ายการเงิน/ทะเบียน</p>',
                    confirmButtonText: 'รับทราบ และกลับสู่หน้าหลัก',
                    confirmButtonColor: '#dc3545',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showCancelButton: false
                }).then(function() {
                    window.location.href = "{{ route('student.dashboard') }}";
                });
            }

            // Real-time Heartbeat Polling (Checks eligibility every 60-90 seconds with random jitter)
            var heartbeatTimeout = null;
            function scheduleHeartbeat() {
                if (isRevoked || isSubmitted) return;
                var jitterDelay = 60000 + Math.floor(Math.random() * 30000);
                heartbeatTimeout = setTimeout(function() {
                    if (isRevoked || isSubmitted) return;

                    $.ajax({
                        url: "{{ route('student.exam.checkEligibility', $attempt->id) }}",
                        method: "POST",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        dataType: "json",
                        success: function(res) {
                            if (res && res.eligible === false && !res.completed) {
                                showRevokedEligibility(res.reason);
                            }
                        },
                        error: function(xhr) {
                            if (xhr.status === 403 && xhr.responseJSON && xhr.responseJSON.ineligible) {
                                showRevokedEligibility(xhr.responseJSON.reason);
                            }
                        },
                        complete: function() {
                            if (!isRevoked && !isSubmitted) {
                                scheduleHeartbeat();
                            }
                        }
                    });
                }, jitterDelay);
            }
            scheduleHeartbeat();

            // ====================================================
            // ATOMIC QUEUED ANSWER SAVER (No race conditions, serialized per question)
            // ====================================================
            var csrfToken = "{{ csrf_token() }}";
            var saveUrl = "{{ route('student.exam.saveAnswer', $attempt->id) }}";

            var AnswerSaver = (function () {
                var state = {}; // qid -> { inFlight: bool, pending: payload, lastSentKey: str }

                function getPayloadKey(payload) {
                    if (!payload) return '';
                    if (payload.choice_id !== undefined) {
                        return 'c:' + (payload.choice_id || 'null');
                    }
                    return 't:' + (payload.answer_text !== null && payload.answer_text !== undefined ? payload.answer_text.trim() : '');
                }

                function updateSaveIndicator() {
                    var $ind = $('#saveStatusIndicator');
                    var $txt = $('#saveStatusText');
                    if (!$ind.length) return;

                    var activeCount = 0;
                    for (var q in state) {
                        if (state[q].inFlight || state[q].pending) activeCount++;
                    }

                    if (activeCount > 0) {
                        $ind.removeClass('text-success text-danger').addClass('text-warning');
                        $ind.find('i').removeClass('fa-check-circle fa-exclamation-triangle').addClass('fa-sync fa-spin');
                        $txt.text('กำลังบันทึกคำตอบ (' + activeCount + ' ข้อ)...');
                    } else {
                        $ind.removeClass('text-warning text-danger').addClass('text-success');
                        $ind.find('i').removeClass('fa-sync fa-spin fa-exclamation-triangle').addClass('fa-check-circle');
                        $txt.text('บันทึกคำตอบอัตโนมัติแล้ว');
                    }
                }

                function markNavPending(qid, isPending) {
                    var btn = $('#nav-btn-' + qid);
                    if (isPending) {
                        btn.addClass('save-pending');
                    } else {
                        btn.removeClass('save-pending');
                    }
                }

                function showSessionExpired() {
                    if (isSubmitted) return;
                    isSubmitted = true;
                    Swal.fire({
                        icon: 'warning',
                        title: 'เซสชันการเชื่อมต่อหมดอายุ!',
                        text: 'เซสชันหมดอายุเนื่องจากเปิดหน้าสอบทิ้งไว้นานหรือสัญญาณขาดหาย กรุณาเข้าสู่ระบบใหม่ คำตอบที่บันทึกแล้วจะไม่สูญหาย',
                        confirmButtonText: 'เข้าสู่ระบบใหม่',
                        allowOutsideClick: false,
                        allowEscapeKey: false
                    }).then(function() {
                        window.location.href = "{{ route('login') }}";
                    });
                }

                function queue(qid, payload) {
                    if (isRevoked) return;

                    var s = state[qid] || (state[qid] = { inFlight: false, pending: null, lastSentKey: null });
                    var currentKey = getPayloadKey(payload);

                    // If identical to last successfully saved value and not currently transmitting, skip
                    if (currentKey === s.lastSentKey && !s.inFlight) {
                        return;
                    }

                    s.pending = payload;
                    markNavPending(qid, true);
                    updateSaveIndicator();

                    if (!s.inFlight) {
                        flush(qid, 0);
                    }
                }

                function flush(qid, retryAttempt) {
                    if (isRevoked) return;
                    var s = state[qid];
                    if (!s || !s.pending) return;

                    var payloadToSent = s.pending;
                    s.pending = null;
                    s.inFlight = true;
                    var hadError = false;

                    var postData = $.extend({
                        _token: csrfToken,
                        question_id: qid
                    }, payloadToSent);

                    $.ajax({
                        url: saveUrl,
                        method: "POST",
                        data: postData,
                        timeout: 30000,
                        dataType: "json",
                        success: function (res) {
                            s.lastSentKey = getPayloadKey(payloadToSent);
                            markNavPending(qid, false);
                        },
                        error: function (xhr) {
                            hadError = true;
                            console.error("Save answer failed for question " + qid, xhr);
                            if (xhr.status === 403) {
                                if (xhr.responseJSON && xhr.responseJSON.ineligible) {
                                    showRevokedEligibility(xhr.responseJSON.reason);
                                }
                                // Do not retry 403 (exam already completed or unauthorized)
                                markNavPending(qid, false);
                                return;
                            }
                            if (xhr.status === 419) {
                                showSessionExpired();
                                return;
                            }
                            if (xhr.status === 422) {
                                // Do not retry validation errors
                                markNavPending(qid, false);
                                return;
                            }

                            // Keep current payload pending for retry if no newer value was queued in the meantime
                            if (!s.pending) {
                                s.pending = payloadToSent;
                            }

                            // Exponential backoff retry (1s, 2s, 4s, 8s, max 5 retries)
                            if (retryAttempt < 5) {
                                var delay = Math.min(1000 * Math.pow(2, retryAttempt), 8000);
                                setTimeout(function () {
                                    if (!s.inFlight && s.pending) {
                                        flush(qid, retryAttempt + 1);
                                    }
                                }, delay);
                            }
                        },
                        complete: function () {
                            s.inFlight = false;
                            updateSaveIndicator();
                            // Only immediately flush if a newer answer arrived while in-flight (not on error retry)
                            if (!hadError && s.pending) {
                                flush(qid, 0);
                            }
                        }
                    });
                }

                function hasUnsaved() {
                    for (var q in state) {
                        if (state[q].inFlight || state[q].pending) return true;
                    }
                    return false;
                }

                return {
                    queue: queue,
                    hasUnsaved: hasUnsaved,
                    updateIndicator: updateSaveIndicator
                };
            })();

            // Click behavior for Choice Box
            $('.choice-box').click(function(e) {
                if (!$(e.target).is('input')) {
                    $(this).find('input[type=radio]').prop('checked', true).trigger('change');
                }
            });

            // Ajax saving logic for radio options (Serialized per question)
            $('.exam-radio').change(function() {
                var radio = $(this);
                var questionId = radio.attr('data-question-id');
                var choiceId = radio.val();

                // Style update for options inside the question card
                var card = radio.closest('.question-card');
                card.find('.choice-box').removeClass('choice-selected border-primary bg-primary-light').addClass('border-secondary-light bg-light');
                radio.closest('.choice-box').addClass('choice-selected border-primary bg-primary-light').removeClass('border-secondary-light bg-light');

                // Highlight navigator button
                var navBtn = $('#nav-btn-' + questionId);
                navBtn.addClass('answered');

                // Queue to atomic AnswerSaver
                AnswerSaver.queue(questionId, { choice_id: choiceId });
            });

            // Ajax saving logic for textareas (essay questions) - Debounced input + immediate on blur
            var essayTimers = {};
            $('.exam-textarea').on('input', function() {
                var textarea = $(this);
                var questionId = textarea.attr('data-question-id');
                var answerText = textarea.val();

                // Highlight navigator button immediately
                var navBtn = $('#nav-btn-' + questionId);
                if (answerText.trim() !== '') {
                    navBtn.addClass('answered');
                } else {
                    navBtn.removeClass('answered');
                }

                clearTimeout(essayTimers[questionId]);
                essayTimers[questionId] = setTimeout(function() {
                    AnswerSaver.queue(questionId, { answer_text: answerText });
                }, 800);
            }).on('blur', function() {
                var textarea = $(this);
                var questionId = textarea.attr('data-question-id');
                var answerText = textarea.val();

                clearTimeout(essayTimers[questionId]);
                AnswerSaver.queue(questionId, { answer_text: answerText });
            });

            // Smooth scroll for anchor tags (with automatic section switching!)
            $('a[href^="#question-"]').on('click', function(e) {
                e.preventDefault();
                var targetId = this.hash;
                var $target = $(targetId);
                if (!$target.length) return;

                // If question belongs to another section panel that is currently hidden, show that section first!
                var $parentPanel = $target.closest('.exam-section-panel');
                if ($parentPanel.length && $parentPanel.hasClass('d-none')) {
                    var targetSectionIndex = $parentPanel.data('section-index');
                    advanceToSection(targetSectionIndex);
                }

                var offset = $(window).width() < 768 ? 120 : 80;
                setTimeout(function() {
                    $('html, body').stop().animate({
                        'scrollTop': $target.offset().top - offset
                    }, 400, 'swing');
                }, 50);
            });

            // Fallback smooth scroll for other anchor tags
            $('a[href^="#"]:not([href^="#question-"])').on('click', function(e) {
                e.preventDefault();
                var target = this.hash;
                var $target = $(target);
                if (!$target.length) return;
                var offset = $(window).width() < 768 ? 120 : 80;
                $('html, body').stop().animate({
                    'scrollTop': $target.offset().top - offset
                }, 400, 'swing');
            });

            // ScrollSpy highlight active question in navigator
            function updateActiveQuestionNav() {
                var scrollPosition = $(window).scrollTop() + 150; // offset
                var activeId = null;
                $('.question-card:visible').each(function() {
                    var card = $(this);
                    var top = card.offset().top;
                    var bottom = top + card.outerHeight();
                    var id = card.attr('id').replace('question-', '');
                    
                    if (scrollPosition >= top && scrollPosition <= bottom) {
                        activeId = id;
                    }
                });
                
                if (activeId) {
                    $('.nav-grid-btn').removeClass('current-active');
                    var activeBtn = $('#nav-btn-' + activeId);
                    activeBtn.addClass('current-active');

                    // Center the active button in the mobile horizontal scroll container
                    if ($(window).width() < 768) {
                        var container = $('.nav-buttons-container');
                        if (container.length) {
                            var scrollLeft = activeBtn.position().left + container.scrollLeft() - (container.width() / 2) + (activeBtn.width() / 2);
                            container.stop().animate({ scrollLeft: scrollLeft }, 200);
                        }
                    }
                }
            }

            $(window).on('scroll resize', updateActiveQuestionNav);
            updateActiveQuestionNav(); // run on load

            // Confirm submission handler
            $('#examForm').on('submit', function(e) {
                // If timeRemaining <= 0, it means it is auto-submitted on timeout, so submit directly
                if (timeRemaining <= 0) {
                    return;
                }
                
                e.preventDefault();
                var form = this;

                // Validate if all questions are answered
                var unanswered = [];
                var firstUnansweredCard = null;

                $('.question-card').each(function(index) {
                    var $card = $(this);
                    var isAnswered = false;

                    // 1. Check choice radio
                    if ($card.find('.exam-radio:checked').length > 0) {
                        isAnswered = true;
                    }

                    // 2. Check essay textarea
                    var $textarea = $card.find('.exam-textarea');
                    if ($textarea.length > 0 && $textarea.val().trim() !== '') {
                        isAnswered = true;
                    }

                    if (!isAnswered) {
                        var qNumber = index + 1;
                        unanswered.push(qNumber);
                        if (!firstUnansweredCard) {
                            firstUnansweredCard = $card;
                        }
                    }
                });

                if (unanswered.length > 0) {
                    var missingText = unanswered.length <= 15
                        ? 'ข้อที่ยังไม่ได้ตอบ: <b>' + unanswered.join(', ') + '</b>'
                        : 'ยังไม่ได้ตอบอีก <b>' + unanswered.length + '</b> ข้อ (เช่น ข้อ ' + unanswered.slice(0, 10).join(', ') + '...)';

                    Swal.fire({
                        icon: 'warning',
                        title: 'คุณยังตอบข้อสอบไม่ครบ!',
                        html: '<p class="text-secondary mb-3">กรุณาตรวจสอบและตอบคำถามให้ครบทุกข้อก่อนส่งข้อสอบ</p>' +
                              '<div class="alert alert-warning py-2 px-3 text-left font-weight-bold text-sm" style="border-radius:8px; line-height:1.6;">' +
                              '<i class="fas fa-exclamation-triangle mr-1"></i> ' + missingText + '</div>',
                        confirmButtonText: 'ไปทำข้อที่ยังไม่ตอบ (' + unanswered[0] + ')',
                        confirmButtonColor: '#007bff',
                        showCancelButton: true,
                        cancelButtonText: 'ปิดหน้าต่าง',
                        cancelButtonColor: '#6c757d'
                    }).then((result) => {
                        if (result.isConfirmed && firstUnansweredCard) {
                            // If in section mode and card is in hidden section, advance to that section
                            var $parentPanel = firstUnansweredCard.closest('.exam-section-panel');
                            if ($parentPanel.length && $parentPanel.hasClass('d-none')) {
                                var targetSectionIndex = $parentPanel.data('section-index');
                                advanceToSection(targetSectionIndex);
                            }
                            var offset = $(window).width() < 768 ? 120 : 80;
                            $('html, body').stop().animate({
                                'scrollTop': firstUnansweredCard.offset().top - offset
                            }, 400, 'swing');

                            // Highlight the unanswered question card
                            firstUnansweredCard.addClass('border-warning').css('box-shadow', '0 0 15px rgba(255,193,7,0.5)');
                            setTimeout(function() {
                                firstUnansweredCard.removeClass('border-warning').css('box-shadow', '');
                            }, 2500);
                        }
                    });
                    return;
                }

                var hasUnsaved = (typeof AnswerSaver !== 'undefined' && AnswerSaver.hasUnsaved) ? AnswerSaver.hasUnsaved() : false;
                var warningText = hasUnsaved
                    ? 'ยังมีคำตอบบางข้อกำลังประมวลผลบันทึก ระบบจะทำการส่งคำตอบทั้งหมดบนหน้าจอของคุณไปพร้อมกันโดยอัตโนมัติ คุณแน่ใจหรือไม่ว่าต้องการส่งข้อสอบ?'
                    : 'คุณตอบคำถามครบทุกข้อแล้ว คุณแน่ใจหรือไม่ว่าต้องการส่งข้อสอบ?';

                Swal.fire({
                    title: 'ยืนยันการส่งข้อสอบ?',
                    text: warningText,
                    icon: hasUnsaved ? 'warning' : 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'ตกลง, ส่งข้อสอบ!',
                    cancelButtonText: 'ยกเลิก'
                }).then((result) => {
                    if (result.isConfirmed) {
                        isSubmitted = true;
                        form.submit();
                    }
                });
            });

            // Anti-Cheating & Fullscreen Enforcement
            var forceFullscreen = {{ config('exam.enforce_force_fullscreen', false) && $exam->force_fullscreen ? 'true' : 'false' }};
            var maxFocusEscapes = {{ config('exam.enforce_focus_escapes', true) ? (int)$exam->max_focus_escapes : 0 }};
            // Load persisted count from server so refresh does NOT reset it
            var focusEscapeCount = {{ $attempt->focus_escape_count ?? 0 }};
            var isSubmitted = false;
            var isWarningOpen = false;
            var lastEscapeReason = '';
            var isWarningModalShown = false;
            var isPageUnloading = false;
            var lastTickTime = Date.now();
            var pageGracePeriodUntil = Date.now() + 2500;
            var unfocusedDuration = 0;
            var touchFromBottom = false;
            var touchStartTime = 0;
            var touchStartsAtTop = false;

            window.addEventListener('beforeunload', function() {
                isPageUnloading = true;
            });

            // iPad & Standalone PWA detection
            var isIPad = (/Macintosh/i.test(navigator.userAgent) && (navigator.maxTouchPoints && navigator.maxTouchPoints > 1)) || /iPad/i.test(navigator.userAgent);
            var isStandalone = window.navigator.standalone === true || window.matchMedia('(display-mode: standalone)').matches;
            var lastTouchInteractionTime = Date.now();

            function isFullscreenActive() {
                return !!(document.fullscreenElement || document.webkitFullscreenElement || document.webkitIsFullScreen || document.mozFullScreen || document.msFullscreenElement);
            }

            function enterFullscreen() {
                var elem = document.documentElement;
                if (elem.requestFullscreen) {
                    elem.requestFullscreen().catch(function(err) {});
                } else if (elem.webkitRequestFullscreen) {
                    elem.webkitRequestFullscreen().catch(function(err) {});
                } else if (elem.msRequestFullscreen) {
                    elem.msRequestFullscreen().catch(function(err) {});
                }
            }

            var pendingEscapeStartedAt = null;

            function flushPendingEscapeDuration() {
                if (!pendingEscapeStartedAt) {
                    return;
                }
                var awaySeconds = Math.max(0, Math.round((Date.now() - pendingEscapeStartedAt) / 1000));
                pendingEscapeStartedAt = null;

                var token = "{{ csrf_token() }}";
                var url = "{{ route('student.exam.focusEscape', $attempt->id) }}";
                var body = '_token=' + encodeURIComponent(token)
                    + '&update_duration=1'
                    + '&duration_seconds=' + encodeURIComponent(awaySeconds);

                if (window.fetch) {
                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-CSRF-TOKEN': token,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: body,
                        keepalive: true
                    }).catch(function() {});
                } else {
                    $.ajax({
                        url: url,
                        method: "POST",
                        data: { _token: token, update_duration: 1, duration_seconds: awaySeconds }
                    });
                }
            }

            function handleFocusEscape(reason, eventType, knownDurationSeconds) {
                if (isSubmitted || isWarningOpen || isPageUnloading || Date.now() < pageGracePeriodUntil) {
                    return;
                }
                if (typeof Swal !== 'undefined' && Swal.isVisible()) {
                    return;
                }
                isWarningOpen = true;
                lastEscapeReason = reason;

                var evType = eventType || 'unknown';
                var visState = document.visibilityState || (document.hidden ? 'hidden' : 'visible');
                if (knownDurationSeconds === undefined || knownDurationSeconds === null) {
                    pendingEscapeStartedAt = Date.now();
                } else {
                    pendingEscapeStartedAt = null;
                }

                // Immediately increment count and show warning modal without waiting for network lag
                focusEscapeCount++;
                showFocusEscapeWarning(reason);

                // Persist to database in background (with keepalive: true so iOS suspend does not drop it)
                var token = "{{ csrf_token() }}";
                var url = "{{ route('student.exam.focusEscape', $attempt->id) }}";
                var payload = {
                    _token: token,
                    event: evType,
                    reason: reason,
                    visibility_state: visState
                };
                if (knownDurationSeconds !== undefined && knownDurationSeconds !== null) {
                    payload.duration_seconds = knownDurationSeconds;
                }

                if (window.fetch) {
                    var bodyParts = Object.keys(payload).map(function(k) {
                        return encodeURIComponent(k) + '=' + encodeURIComponent(payload[k]);
                    }).join('&');
                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-CSRF-TOKEN': token,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: bodyParts,
                        keepalive: true
                    }).then(function(res) {
                        return res.json();
                    }).then(function(res) {
                        if (res && res.focus_escape_count !== undefined) {
                            focusEscapeCount = res.focus_escape_count;
                        }
                    }).catch(function() {});
                } else {
                    $.ajax({
                        url: url,
                        method: "POST",
                        data: payload,
                        success: function(res) {
                            if (res && res.focus_escape_count !== undefined) {
                                focusEscapeCount = res.focus_escape_count;
                            }
                        }
                    });
                }
            }

            function showFocusEscapeWarning(reason) {
                isWarningModalShown = true;
                
                if (maxFocusEscapes > 0 && focusEscapeCount >= maxFocusEscapes) {
                    isSubmitted = true;
                    clearInterval(timerInterval);
                    timeRemaining = 0; // Bypass unanswered validation & confirm prompt

                    var forcedSubmitDone = false;
                    function executeForcedSubmit() {
                        if (forcedSubmitDone) return;
                        forcedSubmitDone = true;
                        if (document.exitFullscreen) {
                            document.exitFullscreen().catch(function() {});
                        }
                        $('#examForm')[0].submit();
                    }

                    // Ensure submission executes within 4.5s even if student refuses to click button
                    setTimeout(executeForcedSubmit, 4500);

                    Swal.fire({
                        title: 'ทำผิดกฎการสอบ!',
                        text: reason + ` เนื่องจากคุณออกจากหน้าจอข้อสอบ${forceFullscreen ? 'หรือยกเลิกโหมดเต็มหน้าจอ' : ''}เกินจำนวนครั้งที่กำหนด (${maxFocusEscapes} ครั้ง) ระบบกำลังส่งข้อสอบโดยอัตโนมัติทันที!`,
                        icon: 'error',
                        confirmButtonText: 'ตกลง (ส่งข้อสอบทันที)',
                        timer: 4000,
                        timerProgressBar: true,
                        allowOutsideClick: false,
                        allowEscapeKey: false
                    }).then(() => {
                        executeForcedSubmit();
                    });
                } else {
                    var remainingMsg = maxFocusEscapes > 0 
                        ? ` (ทำผิดแล้ว ${focusEscapeCount} / ${maxFocusEscapes} ครั้ง หากครบจะส่งข้อสอบอัตโนมัติ)` 
                        : '';
                    Swal.fire({
                        title: 'คำเตือน!',
                        text: reason + ` ห้ามสลับหน้าจอ${forceFullscreen ? 'หรือยกเลิกโหมดเต็มหน้าจอ' : ''}เด็ดขาด!` + remainingMsg,
                        icon: 'warning',
                        confirmButtonText: 'ตกลง, กลับเข้าสู่การสอบ',
                        allowOutsideClick: false,
                        allowEscapeKey: false
                    }).then(() => {
                        flushPendingEscapeDuration();
                        pageGracePeriodUntil = Date.now() + 1500;
                        isWarningOpen = false;
                        isWarningModalShown = false;
                        lastEscapeReason = '';
                        lastTickTime = Date.now();
                        unfocusedDuration = 0;
                        touchFromBottom = false;
                        if (forceFullscreen) {
                            enterFullscreen();
                        }
                    });
                }
            }

            @if(!empty($wasRefreshed))
                isWarningOpen = true;
                Swal.fire({
                    title: 'คำเตือน!',
                    text: 'คุณได้ทำการรีเฟรชหน้าจอข้อสอบ! ห้ามรีเฟรชหรือออกจากหน้าจอข้อสอบเด็ดขาด! (ทำผิดแล้ว {{ $attempt->focus_escape_count }} / {{ $exam->max_focus_escapes }} ครั้ง หากครบจะส่งข้อสอบอัตโนมัติ)',
                    icon: 'warning',
                    confirmButtonText: 'ตกลง, กลับเข้าสู่การสอบ',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then(() => {
                    pageGracePeriodUntil = Date.now() + 1500;
                    isWarningOpen = false;
                    lastTickTime = Date.now();
                    unfocusedDuration = 0;
                    touchFromBottom = false;
                    if (forceFullscreen) {
                        enterFullscreen();
                    }
                });
            @elseif(config('exam.enforce_force_fullscreen', false) && $exam->force_fullscreen)
                // Show fullscreen prompt modal immediately on page load
                isWarningOpen = true;
                var ipadNoticeHtml = (isIPad && !isStandalone)
                    ? '<div class="alert alert-info text-left mt-3 py-2 px-3 mb-0" style="font-size: 0.88rem; border-radius: 8px;"><i class="fas fa-tablet-alt mr-1"></i> <b>คำแนะนำสำหรับ iPad:</b> เพื่อการทำข้อสอบแบบเต็มจอ 100% โดยไม่มีแถบ URL รบกวน สามารถกดปุ่มแชร์ใน Safari แล้วเลือก <b>"เพิ่มไปยังหน้าจอโฮม"</b> (Add to Home Screen) หรือแตะปุ่ม <b>aA</b> บนช่อง URL แล้วเลือก <b>"ซ่อนแถบเครื่องมือ"</b> ได้ครับ</div>'
                    : '';

                Swal.fire({
                    title: 'คำชี้แจงความปลอดภัย',
                    html: 'ข้อสอบนี้บังคับให้ทำในโหมดเต็มหน้าจอ (Fullscreen) เท่านั้น ห้ามสลับหน้าจอหรือปิดโหมดเต็มหน้าจอเด็ดขาด!' + ipadNoticeHtml,
                    icon: 'warning',
                    confirmButtonText: 'เข้าสู่โหมดเต็มหน้าจอเพื่อเริ่มทำข้อสอบ',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then((result) => {
                    pageGracePeriodUntil = Date.now() + 1500;
                    isWarningOpen = false;
                    lastTickTime = Date.now();
                    unfocusedDuration = 0;
                    touchFromBottom = false;
                    enterFullscreen();
                });
            @endif

            if (forceFullscreen) {
                $(document).on('fullscreenchange webkitfullscreenchange mozfullscreenchange MSFullscreenChange', function() {
                    if (!isFullscreenActive()) {
                        if (!isSubmitted && !isWarningOpen && Date.now() >= pageGracePeriodUntil) {
                            // If user is on iPad/iOS and was actively scrolling/touching within the last 1500ms while tab is still visible,
                            // it was caused by Safari's dynamic URL bar gesture rather than an intentional exit
                            if ((isIPad || /iPhone|iPad|iPod/i.test(navigator.userAgent)) && document.visibilityState === 'visible' && (Date.now() - lastTouchInteractionTime < 1500)) {
                                return;
                            }
                            handleFocusEscape('คุณกดยกเลิกโหมดเต็มหน้าจอ!', 'fullscreen_exit');
                        }
                    }
                });
            }

            if (maxFocusEscapes > 0) {
                var isMobileOrTablet = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent) || isIPad;

                // 1. Desktop Window blur ONLY (skip on mobile/tablet where address bar, autofill, or notifications fire blur while tab is still visible)
                if (!isMobileOrTablet) {
                    $(window).on('blur', function() {
                        if (isPageUnloading || Date.now() < pageGracePeriodUntil) return;
                        if (!isSubmitted && !isWarningOpen && !(typeof Swal !== 'undefined' && Swal.isVisible())) {
                            handleFocusEscape('คุณสลับหน้าจอหรือเปิดแท็บใหม่!', 'window_blur');
                        }
                    });
                }

                // 2. Visibility Change (Reliable on both Mobile & Desktop - fires only when tab/app is actually hidden)
                document.addEventListener('visibilitychange', function() {
                    if (isPageUnloading || Date.now() < pageGracePeriodUntil) return;
                    if (document.visibilityState === 'hidden' || document.hidden) {
                        if (!isSubmitted && !isWarningOpen && !(typeof Swal !== 'undefined' && Swal.isVisible())) {
                            handleFocusEscape('คุณสลับหน้าจอหรือเปิดแอปพลิเคชันอื่น!', 'visibility_hidden');
                        }
                    } else if (document.visibilityState === 'visible') {
                        flushPendingEscapeDuration();
                    }
                });

                // 3. iOS App Switcher Gesture Detection & Touch Interaction Tracking
                window.addEventListener('touchstart', function(e) {
                    lastTouchInteractionTime = Date.now();
                    if (e.touches && e.touches.length > 0) {
                        var y = e.touches[0].clientY;
                        // Prevent rubber band pull-down at top edge on iPad Safari
                        if (y <= 50 && window.scrollY <= 5) {
                            touchStartsAtTop = true;
                        } else {
                            touchStartsAtTop = false;
                        }
                        // iOS Home indicator zone is bottom ~40px (tightened from 85px to avoid palm/button false triggers)
                        if (y >= window.innerHeight - 40) {
                            touchFromBottom = true;
                            touchStartTime = Date.now();
                        } else {
                            touchFromBottom = false;
                        }
                    }
                }, { passive: true });

                window.addEventListener('touchmove', function(e) {
                    lastTouchInteractionTime = Date.now();
                    if (touchStartsAtTop && window.scrollY <= 0 && e.touches && e.touches.length > 0) {
                        if (e.touches[0].clientY > 50 && e.cancelable) {
                            e.preventDefault();
                        }
                    }
                }, { passive: false });

                window.addEventListener('touchcancel', function(e) {
                    if (touchFromBottom && (Date.now() - touchStartTime < 2500)) {
                        touchFromBottom = false;
                        // Verify after 250ms if the page actually lost focus or visibility (avoids false positives from palm/2-finger touch)
                        setTimeout(function() {
                            if (isSubmitted || isWarningOpen || isPageUnloading || Date.now() < pageGracePeriodUntil) return;
                            var actuallyHidden = document.hidden || document.visibilityState === 'hidden';
                            if (actuallyHidden && !(typeof Swal !== 'undefined' && Swal.isVisible())) {
                                handleFocusEscape('คุณเปิดหน้าสลับแอป (App Switcher) หรือออกจากหน้าจอสอบ!', 'app_switcher_gesture');
                            }
                        }, 250);
                    }
                }, { passive: true });

                window.addEventListener('touchend', function() {
                    touchFromBottom = false;
                    touchStartsAtTop = false;
                    lastTouchInteractionTime = Date.now();

                    // If fullscreen was momentarily dropped or minimized by Safari on iPad, restore it on user touch
                    if (forceFullscreen && !isSubmitted && !isWarningOpen && !isWarningModalShown) {
                        if (!isFullscreenActive() && document.visibilityState === 'visible') {
                            enterFullscreen();
                        }
                    }
                }, { passive: true });

                // 4. Returning to page from background / App Switcher
                function checkBackgroundGap() {
                    flushPendingEscapeDuration();
                    var now = Date.now();
                    var delta = now - lastTickTime;
                    lastTickTime = now;
                    // Use 3500ms threshold so normal mobile keyboard/rendering pauses do not trigger false positives
                    if (now > pageGracePeriodUntil && delta > 3500) {
                        if (!isSubmitted && !isWarningOpen && !(typeof Swal !== 'undefined' && Swal.isVisible())) {
                            handleFocusEscape('คุณเปิดหน้าสลับแอป (App Switcher) หรือออกจากหน้าจอสอบ!', 'background_gap', Math.round(delta / 1000));
                        }
                    }
                }

                window.addEventListener('pageshow', checkBackgroundGap);
                window.addEventListener('focus', checkBackgroundGap);

                // 5. Suspension gap and continuous document focus polling
                setInterval(function() {
                    var now = Date.now();
                    var delta = now - lastTickTime;
                    lastTickTime = now;

                    if (now < pageGracePeriodUntil) {
                        unfocusedDuration = 0;
                        return;
                    }

                    if (isSubmitted || isWarningOpen || (typeof Swal !== 'undefined' && Swal.isVisible())) {
                        unfocusedDuration = 0;
                        return;
                    }

                    // A: Thread suspension gap (browser paused/backgrounded by iOS for > 3.5 seconds)
                    if (delta > 3500) {
                        handleFocusEscape('คุณเปิดหน้าสลับแอป (App Switcher) หรือออกจากหน้าจอสอบ!', 'background_gap', Math.round(delta / 1000));
                        return;
                    }

                    // B: document.hasFocus() check (Desktop only — avoids false positives on mobile when notifications/UI chrome steal focus while page stays visible)
                    if (!isMobileOrTablet && typeof document.hasFocus === 'function' && !document.hasFocus()) {
                        unfocusedDuration += 200;
                        if (unfocusedDuration >= 1200) {
                            handleFocusEscape('คุณเปิดหน้าสลับแอป (App Switcher) หรือออกจากหน้าจอสอบ!', 'focus_lost_poll');
                        }
                    } else {
                        unfocusedDuration = 0;
                    }
                }, 200);
            }

            // Disable copy, cut, paste and context menu (right click) to prevent cheating
            // (Allow text selection inside .exam-textarea so students can edit their own essay answers)
            $(document).on('contextmenu', function(e) {
                if ($(e.target).is('.exam-textarea, textarea')) {
                    return;
                }
                e.preventDefault();
            });
            $(document).on('cut copy paste', function(e) {
                e.preventDefault();
            });
            $(document).on('selectstart', function(e) {
                if ($(e.target).is('.exam-textarea, textarea, input[type="text"]')) {
                    return;
                }
                e.preventDefault();
            });

            // Prevent mobile pinch-to-zoom and gesture zooming during exam
            document.addEventListener('touchstart', function(e) {
                if (e.touches && e.touches.length > 1) {
                    e.preventDefault();
                }
            }, { passive: false });

            document.addEventListener('gesturestart', function(e) { e.preventDefault(); });
            document.addEventListener('gesturechange', function(e) { e.preventDefault(); });
            document.addEventListener('gestureend', function(e) { e.preventDefault(); });
        });
    </script>
@stop
