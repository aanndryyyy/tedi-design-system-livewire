@storybook([
    'name' => 'Custom Label And Feedback Text',
    'order' => 8,
    'status' => 'stable',
    'args' => [
        'inputId' => 'example-custom',
        'invalid' => true,
    ],
])

{{--
    The number field renders neither its own label nor its own feedback text
    here: both are supplied by the consumer as siblings, exactly as the Angular
    story does, so `label` and `feedbackText` are deliberately not passed. The
    error text is linked with `aria-describedby`, and the external label
    describes the step buttons once tediNumberField has found it.
--}}
<div>
    <tedi:form.label :for="$inputId">Label</tedi:form.label>
    <tedi:number-field :input-id="$inputId" :invalid="(bool) $invalid" :aria-describedby="$inputId.'-error'" />
    <tedi:feedback-text :id="$inputId.'-error'" text="Error message" type="error" />
</div>
