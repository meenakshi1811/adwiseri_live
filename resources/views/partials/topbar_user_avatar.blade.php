{{-- The signed-in user's profile picture on the top bar's profile button (subscriber, staff, admin,
     affiliate). Without a picture, or when its file is missing on the server, a person icon in the
     button's text colour is shown (the old white login.png vanished on the white button). --}}
@php $topbarAvatarUrl = \App\Support\UserUpload::url($user ?? null, 'profile_img'); @endphp
@if ($topbarAvatarUrl)
    <img class="topbar-avatar" src="{{ $topbarAvatarUrl }}" width="26" height="26" alt=""
        onerror="this.onerror=null;var i=document.createElement('i');i.className='fa-solid fa-circle-user topbar-btn-icon';i.setAttribute('aria-hidden','true');this.replaceWith(i);">
@else
    <i class="fa-solid fa-circle-user topbar-btn-icon" aria-hidden="true"></i>
@endif
