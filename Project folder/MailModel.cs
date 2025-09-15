using System.ComponentModel;

namespace RYLWebshopApp
{
    public class MailModel : INotifyPropertyChanged
    {
        private bool claimedBool;

        public string Date { get; set; }
        public string ItemID { get; set; }
        public string Message { get; set; }
        public string Identifier { get; set; }

        public bool ClaimedBool
        {
            get => claimedBool;
            set
            {
                if (claimedBool != value)
                {
                    claimedBool = value;
                    OnPropertyChanged(nameof(ClaimedBool));
                    OnPropertyChanged(nameof(Claimed));
                    OnPropertyChanged(nameof(CanClaim));
                }
            }
        }

        public string Claimed => ClaimedBool ? "Yes" : "No";
        public bool CanClaim => !ClaimedBool;

        public event PropertyChangedEventHandler PropertyChanged;
        private void OnPropertyChanged(string prop) => PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(prop));
    }
}
