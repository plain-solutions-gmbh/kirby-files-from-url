<template>
  <k-dialog
    v-bind="$props"
    :submit-button="$t('upload')"
    :disabled="loading"
    theme="positive"
    size="medium"
    icon="upload"
    class="k-filesfromurl-dialog"
    @submit="submit"
    @cancel="cancel"
  >
    <k-url-field
      :value="url"
      :label="$t('url')"
      name="url"
      @input="url = $event"
    />
    <k-box v-if="error" theme="negative" icon="alert" :text="error" />
    <k-box v-if="loading" theme="info" icon="loader" :text="$t('upload')" />
  </k-dialog>
</template>

<script>
export default {
  mixins: ["dialog"],
  props: {
    endpoint: String,
  },
  emits: ["uploaded"],
  data() {
    return {
      url: "",
      error: false,
      loading: false,
    };
  },
  methods: {
    async submit() {
      this.loading = true;
      this.error = false;

      try {
        const file = await this.$panel.api.get(
          this.endpoint + "/uploadfromurl",
          { url: this.url }
        );
        this.$emit("uploaded", file);
        this.close();
      } catch (error) {
        this.error = error.message;
      } finally {
        this.loading = false;
      }
    },
  },
};
</script>

<style>
.k-filesfromurl-dialog .k-url-field {
  margin-bottom: 0.75rem;
}
</style>
