{{-- The signed-in user's profile picture on the top bar's profile button (subscriber, staff, admin,
     affiliate); the generic person icon when they have not uploaded one, or if the file is missing. --}}
@if (!empty($user->profile_img))
    <img class="topbar-avatar" src="{{ asset('web_assets/users/user' . $user->id . '/' . $user->profile_img) }}" width="26" height="26" alt=""
        onerror="this.onerror=null;this.className='';this.width=20;this.height=20;this.src='{{ asset('web_assets/images/login.png') }}';">
@else
    <img src="{{ asset('web_assets/images/login.png') }}" width="20" height="20" alt="">
@endif
