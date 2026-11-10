<script>
const component = {
  // resolved to the core component by the plugin loader
  extends: "k-filepicker-field",
  computed: {
    buttons() {
      const buttons = component.extends.computed.buttons.call(this);

      if (this.disabled || !this.more || !this.uploads) {
        return buttons;
      }

      buttons.push({
        icon: "url",
        text: this.$t("url"),
        responsive: true,
        click: () =>
          this.$panel.dialog.open({
            component: "k-filesfromurl-dialog",
            props: {
              endpoint: this.endpoints.field,
            },
            on: {
              uploaded: (file) => this.uploadOptions.on.done([file]),
            },
          }),
      });

      return buttons;
    },
  },
};

export default component;
</script>
