@if (UserFeatures::managesProfileAvatar())
    <div class="reserved-profile-avatar">
        <div @class(['users-upload-avatar items-start gap-3.5', 'hidden' => $user->hasAvatar(), 'flex' => ! $user->hasAvatar()])>
            <div class="dots size-16 shrink-0 rounded-full md:size-[88px]" aria-hidden="true"></div>
            <div class="w-full max-w-[280px] min-w-0">
                <input
                    type="file"
                    class="filepond"
                    name="avatar"
                    accept="{{ $avatarAccept }}"
                    aria-label="{{ __('users.profile.avatar_upload') }}"
                    aria-describedby="profile-avatar-limits"
                />
                <p id="profile-avatar-limits" class="mt-1 mb-0 text-xs leading-5 text-ink-600">
                    {{ __('users.profile.avatar_upload_limits', ['size' => $avatarMaxKilobytes, 'dimension' => $avatarMaxDimension]) }}
                </p>
            </div>
        </div>

        <div @class(['users-avatar items-center gap-3', 'hidden' => ! $user->hasAvatar(), 'flex' => $user->hasAvatar()])>
            <img src="{{ $user->getAvatarUrl() }}" class="users-avatar-image size-16 shrink-0 rounded-full object-cover md:size-[88px]" alt="" />
            <button
                class="users-avatar-delete inline-grid size-11 cursor-pointer place-items-center rounded-pill border border-ink-500 hover:bg-page"
                type="button"
                aria-label="{{ __('users.profile.avatar_remove') }}"
            >
                <x-ui.icon name="times" aria-hidden="true" />
            </button>
        </div>
    </div>

    @once
        @push('scripts')
            <script type="text/javascript">
                document.addEventListener('DOMContentLoaded', () => {
                    const profileAvatar = document.querySelector('.reserved-profile-avatar');
                    const avatar = profileAvatar?.querySelector('.users-avatar');
                    const uploadAvatar = profileAvatar?.querySelector('.users-upload-avatar');

                    if (!avatar || !uploadAvatar) return;

                    const uploadUrl = @js(route('user.avatar-upload'));
                    const deleteUrl = @js(route('user.avatar-delete'));
                    FilePond.registerPlugin(
                        FilePondPluginFileValidateSize,
                        FilePondPluginFileValidateType,
                        FilePondPluginImageExifOrientation,
                        FilePondPluginImagePreview,
                        FilePondPluginImageCrop,
                        FilePondPluginImageResize,
                        FilePondPluginImageTransform,
                        FilePondPluginImageValidateSize,
                        FilePondPluginImageEdit,
                    );
                    FilePond.create(uploadAvatar.querySelector('input[type="file"]'), {
                        credits: false,
                        labelIdle: @js('<span class="filepond--label-action">'.e(__('users.profile.avatar_upload')).'</span>'),
                        maxFileSize: '{{ $avatarMaxKilobytes }}KB',
                        imageValidateSizeMaxWidth: {{ $avatarMaxDimension }},
                        imageValidateSizeMaxHeight: {{ $avatarMaxDimension }},
                        imagePreviewHeight: 170,
                        imageCropAspectRatio: '1:1',
                        imageResizeTargetWidth: 200,
                        imageResizeTargetHeight: 200,
                        styleLoadIndicatorPosition: 'center bottom',
                        styleProgressIndicatorPosition: 'right bottom',
                        styleButtonRemoveItemPosition: 'left bottom',
                        styleButtonProcessItemPosition: 'right bottom',
                    });
                    FilePond.setOptions({
                        server: {
                            process: uploadUrl,
                            revert: deleteUrl,
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                        },
                    });
                    avatar.querySelector('.users-avatar-delete').addEventListener('click', () => {
                        HTTP.delete(deleteUrl)
                            .then((response) => {
                                if (response.data.status === 'OK') {
                                    avatar.classList.replace('flex', 'hidden');
                                    uploadAvatar.classList.replace('hidden', 'flex');
                                    uploadAvatar.querySelector('input[type="file"]').focus();
                                }
                            })
                            .catch((error) => alert(error));
                    });
                });
            </script>
        @endpush
    @endonce
@endif
