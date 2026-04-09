<?php

namespace Botble\CarManager\Http\Controllers\Customers;

use Botble\ACL\Http\Requests\UpdatePasswordRequest;
use Botble\Base\Facades\BaseHelper;
use Botble\Base\Facades\EmailHandler;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\CarManager\Enums\BookingStatusEnum;
use Botble\CarManager\Facades\InvoiceHelper;
use Botble\CarManager\Forms\Fronts\Auth\ChangePasswordForm;
use Botble\CarManager\Forms\Fronts\Customers\CustomerForm;
use Botble\CarManager\Http\Requests\AvatarRequest;
use Botble\CarManager\Http\Requests\Fronts\Customers\EditCustomerRequest;
use Botble\CarManager\Http\Requests\UpdateBookingCompletionRequest;
use Botble\CarManager\Models\Booking;
use Botble\CarManager\Models\CarReview;
use Botble\CarManager\Models\Invoice;
use Botble\Media\Facades\RvMedia;
use Botble\Media\Services\ThumbnailService;
use Botble\SeoHelper\Facades\SeoHelper;
use Botble\Theme\Facades\Theme;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class PublicController extends BaseController
{
    public function __construct()
    {
        Theme::asset()
            ->add('customer-style', 'vendor/core/plugins/car-manager/css/customer.css');

        if (BaseHelper::isRtlEnabled()) {
            Theme::asset()
                ->add('customer-rtl-style', 'vendor/core/plugins/car-manager/css/customer-rtl.css');
        }

        Theme::asset()
            ->container('footer')
            ->add('cropper-js', 'vendor/core/plugins/car-manager/libraries/cropper/cropper.min.js', ['jquery'])
            ->add('avatar-js', 'vendor/core/plugins/car-manager/js/avatar.js', ['jquery']);

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.account'), route('customer.overview'));
    }

    public function getOverView()
    {
        SeoHelper::setTitle(trans('plugins/car-manager::car-manager.src.account_information'));

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.overview'), route('customer.overview'));

        return Theme::scope('car-manager.customers.overview', [], 'plugins/car-manager::themes.customers.overview')
            ->render();
    }

    public function getEditProfile()
    {
        SeoHelper::setTitle(trans('plugins/car-manager::car-manager.src.profile'));

        $customer = Auth::guard('customer')->user();

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.profile'), route('customer.profile'));

        return Theme::scope('car-manager.customers.profile', ['form' => CustomerForm::createFromModel($customer)], 'plugins/car-manager::themes.customers.profile')
            ->render();
    }

    public function postEditProfile(EditCustomerRequest $request)
    {
        $customer = Auth::guard('customer')->user();
        CustomerForm::createFromModel($customer)->saving(function (CustomerForm $form) use ($request): void {
            $model = $form->getModel();

            $model->fill($request->except('email'));

            $model->save();
        });

        return $this
            ->httpResponse()
            ->setNextUrl(route('customer.profile'))
            ->setMessage(trans('plugins/car-manager::car-manager.src.update_profile_success'));
    }

    public function getChangePassword()
    {
        SeoHelper::setTitle(trans('plugins/car-manager::car-manager.src.change_password'));

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.change_password_title'), route('customer.change-password'));

        return Theme::scope('car-manager.customers.change-password', ['form' => ChangePasswordForm::create()], 'plugins/car-manager::themes.customers.change-password')
            ->render();
    }

    public function postChangePassword(UpdatePasswordRequest $request)
    {
        $customer = Auth::guard('customer')->user();

        ChangePasswordForm::createFromModel($customer)
            ->setRequest($request)
            ->saving(function (ChangePasswordForm $form): void {
                $model = $form->getModel();
                $request = $form->getRequest();

                $model->update([
                    'password' => Hash::make($request->input('password')),
                ]);
            });

        return $this
            ->httpResponse()
            ->setMessage(trans('core/acl::users.password_update_success'));
    }

    public function postAvatar(AvatarRequest $request, ThumbnailService $thumbnailService, BaseHttpResponse $response)
    {
        try {
            $account = auth('customer')->user();

            $result = RvMedia::handleUpload($request->file('avatar_file'), 0, $account->upload_folder);

            if ($result['error']) {
                return $response->setError()->setMessage($result['message']);
            }

            $avatarData = json_decode($request->input('avatar_data'));

            $file = $result['data'];

            $thumbnailService
                ->setImage(RvMedia::getRealPath($file->url))
                ->setSize((int) $avatarData->width, (int) $avatarData->height)
                ->setCoordinates((int) $avatarData->x, (int) $avatarData->y)
                ->setDestinationPath(File::dirname($file->url))
                ->setFileName(File::name($file->url) . 'Front' . File::extension($file->url))
                ->save('crop');

            $account->avatar = $file->url;
            $account->save();

            return $response
                ->setMessage(trans('plugins/car-manager::dashboard.update_avatar_success'))
                ->setData(['url' => RvMedia::url($file->url)]);
        } catch (Exception $exception) {
            return $response
                ->setError()
                ->setMessage($exception->getMessage());
        }
    }

    public function getBookings()
    {
        SeoHelper::setTitle(trans('plugins/car-manager::car-manager.src.bookings'));

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.bookings'), route('customer.bookings'));

        $customer = Auth::guard('customer')->user();

        $bookings = Booking::query()
            ->where('customer_id', $customer->id)->latest('id')
            ->paginate();

        return Theme::scope('car-manager.customers.bookings.list', compact('bookings'), 'plugins/car-manager::themes.customers.bookings.list')
            ->render();
    }

    public function getBookingDetail(int|string $transactionId)
    {
        $booking = Booking::query()
            ->with(['invoice', 'car.pickupCity.state', 'car.pickupCity.country', 'car.returnCity.state', 'car.returnCity.country', 'car.car', 'services', 'payment'])
            ->where([
                'transaction_id' => $transactionId,
                'customer_id' => auth('customer')->id(),
            ])
            ->firstOrFail();

        SeoHelper::setTitle(trans('plugins/car-manager::car-manager.src.booking_information'));

        Theme::breadcrumb()
            ->add(
                trans('plugins/car-manager::car-manager.src.booking_information'),
                route('customer.bookings.show', $transactionId)
            );

        return Theme::scope(
            'car-manager.customers.bookings.detail',
            ['booking' => $booking, 'route' => 'customer.invoices.generate'],
            'plugins/car-manager::themes.customers.bookings.detail'
        )->render();
    }

    public function getGenerateInvoice(int|string $invoiceId, Request $request)
    {
        $invoice = Invoice::query()->findOrFail($invoiceId);

        abort_unless($this->canViewInvoice($invoice), 404);

        if ($request->input('type') === 'print') {
            return InvoiceHelper::streamInvoice($invoice);
        }

        return InvoiceHelper::downloadInvoice($invoice);
    }

    public function printBooking(Booking $booking)
    {
        abort_unless($this->canViewBooking($booking), 404);

        $booking->load(['car', 'services', 'customer', 'invoice', 'payment']);

        return view('plugins/car-manager::bookings.print', compact('booking'));
    }

    protected function canViewBooking(Booking $booking): bool
    {
        return auth('customer')->id() == $booking->customer_id;
    }

    public function updateBookingCompletion(Booking $booking, UpdateBookingCompletionRequest $request)
    {
        abort_unless($this->canViewBooking($booking), 404);

        $data = $request->validated();

        // Handle damage images upload
        if ($request->hasFile('completion_damage_images')) {
            $uploadedImages = [];
            foreach ($request->file('completion_damage_images') as $file) {
                $result = RvMedia::handleUpload($file, 0, 'car-manager/completion-images');
                if ($result['error'] === false) {
                    $uploadedImages[] = $result['data']->url;
                }
            }

            // Merge with existing images if any
            $existingImages = $request->input('existing_damage_images', []);
            $data['completion_damage_images'] = array_merge($existingImages, $uploadedImages);
        } else {
            // Keep only existing images
            $data['completion_damage_images'] = $request->input('existing_damage_images', []);
        }

        // Set completion timestamp if not already set
        if (! $booking->completed_at && $booking->status->getValue() === BookingStatusEnum::COMPLETED) {
            $data['completed_at'] = now();
        }

        $booking->update($data);

        return redirect()
            ->back()
            ->with('success_msg', trans('plugins/car-manager::booking.completion_details_updated_successfully'));
    }

    protected function canViewInvoice(Invoice $invoice): bool
    {
        return auth('customer')->id() == $invoice->customer_id;
    }

    public function getReviews()
    {
        SeoHelper::setTitle(trans('plugins/car-manager::car-manager.src.reviews'));

        $reviews = CarReview::query()
            ->where([
                'customer_id' => auth('customer')->id(),
            ])
            ->with('car')->latest()
            ->paginate(5);

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.reviews'), route('customer.reviews'));

        return Theme::scope(
            'car-manager.customers.reviews',
            compact('reviews'),
            'plugins/car-manager::themes.customers.reviews'
        )->render();
    }

    public function deleteReview($id)
    {
        $review = CarReview::query()
            ->where('id', $id)
            ->where('customer_id', auth('customer')->id())
            ->first();

        if (! $review) {
            return $this
                ->httpResponse()
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.review_not_found'));
        }

        $review->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/car-manager::car-manager.src.review_deleted'));
    }

    public function getUpgradeToVendor()
    {
        $customer = auth('customer')->user();

        if ($customer->is_vendor) {
            return redirect()->route('car-manager.vendor.dashboard')
                ->with('warning_msg', trans('plugins/car-manager::car-manager.src.already_vendor'));
        }

        SeoHelper::setTitle(trans('plugins/car-manager::car-manager.src.upgrade_to_vendor'));

        Theme::breadcrumb()
            ->add(trans('plugins/car-manager::car-manager.src.upgrade_to_vendor'), route('customer.upgrade-to-vendor'));

        return Theme::scope(
            'car-manager.customers.upgrade-to-vendor',
            compact('customer'),
            'plugins/car-manager::themes.customers.upgrade-to-vendor'
        )->render();
    }

    public function postUpgradeToVendor(BaseHttpResponse $response)
    {
        $customer = auth('customer')->user();

        if ($customer->is_vendor) {
            return $response
                ->setError()
                ->setMessage(trans('plugins/car-manager::car-manager.src.already_vendor'));
        }

        $customer->is_vendor = true;
        $customer->save();

        // Send email notification to the customer
        if ($customer->email) {
            EmailHandler::setModule(CAR_MANAGER_MODULE_SCREEN_NAME)
                ->setVariableValues([
                    'customer_name' => $customer->name,
                    'customer_email' => $customer->email,
                    'dashboard_link' => route('car-manager.vendor.dashboard'),
                ])
                ->sendUsingTemplate('vendor-upgrade', $customer->email);
        }

        return $response
            ->setData(['next_url' => route('car-manager.vendor.dashboard')])
            ->setMessage(trans('plugins/car-manager::car-manager.src.vendor_upgrade_success'));
    }
}
